<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Roles allowed to delete customers.
     * Only the super admin may edit customer details.
     */
    private const DELETE_ROLES = ['super_admin', 'admin'];
    private const EDIT_ROLES   = ['super_admin'];

    /**
     * Abort with 401/403 unless the signed-in user has one of the given roles.
     */
    private function requireRole(Request $request, array $roles): void
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Not authenticated. Make sure these routes are inside your admin auth middleware group.');
        abort_unless(in_array($user->role ?? null, $roles, true), 403, 'You do not have permission to perform this action.');
    }

    /**
     * 1. List and Search Customers (CRM Dashboard)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $customers = Customer::withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                // Only sum up orders that are actually paid for
                $q->where('payment_status', 'paid');
            }], 'total_amount')
            ->when($search, function ($query, $search) {
                // Wrap 'orWhere' in a closure so it doesn't break global scopes
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50);

        // Ensure numeric defaults for counts/sums
        $customers->getCollection()->transform(function ($customer) {
            $customer->orders_count    = (int) ($customer->orders_count ?? 0);
            $customer->total_spent     = (float) ($customer->total_spent ?? 0);
            $customer->loyalty_balance = (float) ($customer->loyalty_balance ?? 0);
            return $customer;
        });

        return response()->json($customers);
    }

    /**
     * 2. View Individual Customer Profile & Order History
     */
    public function show($id)
    {
        $customer = Customer::with([
                'orders' => function ($query) {
                    $query->latest(); // newest first
                },
                'orders.items.pricingRule.serviceType',
                'orders.branch',
            ])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('payment_status', 'paid');
            }], 'total_amount')
            ->findOrFail($id);

        // Passwords are hashed and can never be shown. Only tell the UI whether one is set,
        // and make sure the hash itself is never sent to the browser.
        $customer->setAttribute('has_password', !empty($customer->getRawOriginal('password')));
        $customer->makeHidden(['password', 'remember_token']);

        return response()->json($customer);
    }

    /**
     * 3. Edit customer details (super admin only).
     * Only name, phone and email can be changed. The password is deliberately not editable here.
     */
    public function update(Request $request, $id)
    {
        $this->requireRole($request, self::EDIT_ROLES);

        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')->ignore($customer->id)],
            'email' => 'nullable|email|max:255',
        ]);

        $validated['email'] = $validated['email'] ?? null;
        $old = $customer->only(['name', 'phone', 'email']);

        // forceFill so this works even if the fields are not in the model's $fillable list
        $customer->forceFill($validated)->save();

        Log::info("Customer #{$customer->id} details edited", [
            'old'      => $old,
            'new'      => $customer->only(['name', 'phone', 'email']),
            'admin_id' => $request->user()->id,
        ]);

        return response()->json([
            'message'  => 'Customer updated successfully.',
            'customer' => $customer->makeHidden(['password', 'remember_token']),
        ]);
    }

    /**
     * 4. Delete one or many customers.
     *
     * Customers with order history are NOT deleted (that would erase sales records),
     * unless the Customer model uses SoftDeletes, in which case they are safely archived.
     */
    public function bulkDelete(Request $request)
    {
        $this->requireRole($request, self::DELETE_ROLES);

        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ]);

        $usesSoftDeletes = in_array(
            \Illuminate\Database\Eloquent\SoftDeletes::class,
            class_uses_recursive(Customer::class),
            true
        );

        $customers = Customer::whereIn('id', $validated['ids'])->withCount('orders')->get();

        $deletedIds = [];
        $skipped    = [];

        foreach ($customers as $customer) {
            if (!$usesSoftDeletes && $customer->orders_count > 0) {
                $skipped[] = [
                    'id'     => $customer->id,
                    'name'   => $customer->name,
                    'reason' => "has {$customer->orders_count} order(s) on record",
                ];
                continue;
            }

            try {
                DB::transaction(fn () => $customer->delete());
                $deletedIds[] = $customer->id;
            } catch (\Throwable $e) {
                Log::error("Failed to delete customer #{$customer->id}: " . $e->getMessage());
                $skipped[] = [
                    'id'     => $customer->id,
                    'name'   => $customer->name,
                    'reason' => 'linked to other records',
                ];
            }
        }

        if ($deletedIds) {
            Log::info('Customers deleted', [
                'ids'      => $deletedIds,
                'admin_id' => $request->user()->id,
            ]);
        }

        $skippedText = collect($skipped)->map(fn ($s) => "{$s['name']} ({$s['reason']})")->implode('; ');

        if (empty($deletedIds)) {
            return response()->json([
                'message' => $skipped
                    ? "No customers were deleted. {$skippedText}."
                    : 'No matching customers were found.',
                'deleted'     => 0,
                'deleted_ids' => [],
                'skipped'     => $skipped,
            ], 422);
        }

        $message = count($deletedIds) . ' customer(s) deleted.';
        if ($skipped) {
            $message .= ' Not deleted: ' . $skippedText . '.';
        }

        return response()->json([
            'message'     => $message,
            'deleted'     => count($deletedIds),
            'deleted_ids' => $deletedIds,
            'skipped'     => $skipped,
        ]);
    }

    /**
     * 5. Manually Adjust Loyalty Points (Add/Deduct or Give Bonus)
     */
    public function adjustLoyalty(Request $request, $id)
    {
        $validated = $request->validate([
            'action' => 'required|in:add,subtract,set',
            'points' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:255',
        ]);

        $customer   = Customer::findOrFail($id);
        $oldBalance = $customer->loyalty_balance;

        if ($validated['action'] === 'add') {
            $customer->increment('loyalty_balance', $validated['points']);
        } elseif ($validated['action'] === 'subtract') {
            // Protect against negative balance by only deducting up to their current max
            $deductAmount = min($customer->loyalty_balance, $validated['points']);
            $customer->decrement('loyalty_balance', $deductAmount);
        } elseif ($validated['action'] === 'set') {
            $customer->loyalty_balance = $validated['points'];
            $customer->save();
        }

        // Keep an audit trail in laravel.log for financial security
        Log::info("Loyalty points manually adjusted for Customer #{$id}", [
            'action'      => $validated['action'],
            'points'      => $validated['points'],
            'old_balance' => $oldBalance,
            'new_balance' => $customer->fresh()->loyalty_balance,
            'reason'      => $validated['reason'] ?? 'Admin manual adjustment',
            'admin_id'    => auth()->id() ?? 'System',
        ]);

        return response()->json([
            'message'     => 'Loyalty points updated successfully.',
            'new_balance' => $customer->fresh()->loyalty_balance,
        ]);
    }

    /**
     * 6. Export Contacts (Extract Phones and Emails for Marketing)
     */
    public function exportContacts()
    {
        $contacts = Customer::select('id', 'name', 'phone', 'email', 'loyalty_balance', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($contacts);
    }

    /**
     * 7. POS Lookup (Used by the POS Checkout page)
     */
    public function lookup(Request $request)
    {
        $phone = $request->query('phone');

        if (!$phone) {
            return response()->json(['exists' => false]);
        }

        $customer = Customer::where('phone', 'like', "%{$phone}%")->first();

        if ($customer) {
            return response()->json([
                'exists'          => true,
                'id'              => $customer->id,
                'name'            => $customer->name,
                'phone'           => $customer->phone,
                'email'           => $customer->email,
                'loyalty_balance' => $customer->loyalty_balance,
            ]);
        }

        return response()->json(['exists' => false]);
    }

    // =====================================================================
    // CUSTOMER REPORTS
    // =====================================================================

    /**
     * 8. Generate a customer report (returns headers + rows + summary as JSON;
     *    the CRM page renders it and handles CSV export / printing).
     */
    public function report(Request $request)
    {
        $v = $request->validate([
            'type'       => 'required|in:directory,top_spenders,frequent,new_customers,inactive,loyalty,outstanding',
            'filter'     => 'nullable|in:today,this_week,this_month,this_year,all_time,custom',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'days'       => 'nullable|integer|min:1|max:3650',
        ]);

        $filter = $v['filter'] ?? 'all_time';
        if ($filter === 'custom') {
            abort_if(empty($v['start_date']) || empty($v['end_date']), 422, 'Please choose both a start and an end date.');
        }

        [$from, $to, $rangeLabel] = $this->resolveRange($filter, $v['start_date'] ?? null, $v['end_date'] ?? null);
        $days = (int) ($v['days'] ?? 60);

        $report = match ($v['type']) {
            'directory'     => $this->reportDirectory(),
            'top_spenders'  => $this->reportTopSpenders($from, $to, $rangeLabel),
            'frequent'      => $this->reportFrequent($from, $to, $rangeLabel),
            'new_customers' => $this->reportNewCustomers($from, $to, $rangeLabel),
            'inactive'      => $this->reportInactive($days),
            'loyalty'       => $this->reportLoyalty(),
            'outstanding'   => $this->reportOutstanding($from, $to, $rangeLabel),
        };

        $report['generated_at'] = now()->format('d M Y, h:i A');

        return response()->json($report);
    }

    private function resolveRange(string $filter, ?string $start, ?string $end): array
    {
        $now = Carbon::now();

        return match ($filter) {
            'today'      => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
            'this_week'  => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek(), 'This week'],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'This month'],
            'this_year'  => [$now->copy()->startOfYear(), $now->copy()->endOfYear(), 'This year'],
            'custom'     => [
                Carbon::parse($start)->startOfDay(),
                Carbon::parse($end)->endOfDay(),
                Carbon::parse($start)->format('d M Y') . ' to ' . Carbon::parse($end)->format('d M Y'),
            ],
            default      => [null, null, 'All time'],
        };
    }

    private function fmtDate($value): string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : '—';
    }

    private function reportDirectory(): array
    {
        $data = DB::table('customers')
            ->leftJoin('orders', 'orders.customer_id', '=', 'customers.id')
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email', 'customers.loyalty_balance', 'customers.created_at')
            ->select(
                'customers.name', 'customers.phone', 'customers.email', 'customers.loyalty_balance', 'customers.created_at',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw("COALESCE(SUM(CASE WHEN orders.payment_status = 'paid' THEN orders.total_amount ELSE 0 END), 0) as spent"),
                DB::raw('MAX(orders.created_at) as last_order')
            )
            ->orderBy('customers.name')
            ->limit(5000)
            ->get();

        return [
            'title'   => 'Customer Directory',
            'range'   => 'All customers',
            'headers' => ['Customer', 'Phone', 'Email', 'Joined', 'Orders', 'Paid Spend (KES)', 'Last Order', 'Loyalty Pts'],
            'rows'    => $data->map(fn ($r) => [
                $r->name, $r->phone ?: '—', $r->email ?: '—', $this->fmtDate($r->created_at),
                (int) $r->orders_count, (float) $r->spent, $this->fmtDate($r->last_order), (float) $r->loyalty_balance,
            ])->all(),
            'summary' => [
                'Customers'              => $data->count(),
                'Total Paid Spend (KES)' => (float) $data->sum('spent'),
                'Total Orders'           => (int) $data->sum('orders_count'),
                'Loyalty Points'         => (float) $data->sum('loyalty_balance'),
            ],
        ];
    }

    private function reportTopSpenders($from, $to, string $rangeLabel): array
    {
        $data = DB::table('customers')
            ->join('orders', 'orders.customer_id', '=', 'customers.id')
            ->where('orders.payment_status', 'paid')
            ->when($from, fn ($q) => $q->where('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('orders.created_at', '<=', $to))
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email')
            ->select(
                'customers.name', 'customers.phone', 'customers.email',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw('SUM(orders.total_amount) as spent'),
                DB::raw('MAX(orders.created_at) as last_order')
            )
            ->orderByDesc('spent')
            ->limit(100)
            ->get();

        $rank = 0;

        return [
            'title'   => 'Top Spenders (Paid Orders)',
            'range'   => $rangeLabel,
            'headers' => ['#', 'Customer', 'Phone', 'Email', 'Paid Orders', 'Total Spent (KES)', 'Avg Order (KES)', 'Last Order'],
            'rows'    => $data->map(function ($r) use (&$rank) {
                $rank++;
                return [
                    $rank, $r->name, $r->phone ?: '—', $r->email ?: '—', (int) $r->orders_count,
                    (float) $r->spent, round($r->spent / max(1, $r->orders_count), 2), $this->fmtDate($r->last_order),
                ];
            })->all(),
            'summary' => [
                'Customers'         => $data->count(),
                'Total Spent (KES)' => (float) $data->sum('spent'),
            ],
        ];
    }

    private function reportFrequent($from, $to, string $rangeLabel): array
    {
        $data = DB::table('customers')
            ->join('orders', 'orders.customer_id', '=', 'customers.id')
            ->when($from, fn ($q) => $q->where('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('orders.created_at', '<=', $to))
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email')
            ->select(
                'customers.name', 'customers.phone', 'customers.email',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw('SUM(orders.total_amount) as value'),
                DB::raw('MAX(orders.created_at) as last_order')
            )
            ->orderByDesc('orders_count')
            ->orderByDesc('value')
            ->limit(100)
            ->get();

        $rank = 0;

        return [
            'title'   => 'Most Frequent Customers',
            'range'   => $rangeLabel,
            'headers' => ['#', 'Customer', 'Phone', 'Email', 'Orders', 'Order Value (KES)', 'Last Order'],
            'rows'    => $data->map(function ($r) use (&$rank) {
                $rank++;
                return [$rank, $r->name, $r->phone ?: '—', $r->email ?: '—', (int) $r->orders_count, (float) $r->value, $this->fmtDate($r->last_order)];
            })->all(),
            'summary' => [
                'Customers' => $data->count(),
                'Orders'    => (int) $data->sum('orders_count'),
            ],
        ];
    }

    private function reportNewCustomers($from, $to, string $rangeLabel): array
    {
        $data = DB::table('customers')
            ->leftJoin('orders', 'orders.customer_id', '=', 'customers.id')
            ->when($from, fn ($q) => $q->where('customers.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('customers.created_at', '<=', $to))
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email', 'customers.created_at')
            ->select(
                'customers.name', 'customers.phone', 'customers.email', 'customers.created_at',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as value')
            )
            ->orderByDesc('customers.created_at')
            ->limit(1000)
            ->get();

        return [
            'title'   => 'New Customers',
            'range'   => $rangeLabel,
            'headers' => ['Customer', 'Phone', 'Email', 'Joined', 'Orders', 'Order Value (KES)'],
            'rows'    => $data->map(fn ($r) => [
                $r->name, $r->phone ?: '—', $r->email ?: '—', $this->fmtDate($r->created_at), (int) $r->orders_count, (float) $r->value,
            ])->all(),
            'summary' => [
                'New Customers'          => $data->count(),
                'Placed At Least 1 Order' => $data->where('orders_count', '>', 0)->count(),
            ],
        ];
    }

    private function reportInactive(int $days): array
    {
        $cutoff = Carbon::now()->subDays($days);

        $data = DB::table('customers')
            ->leftJoin('orders', 'orders.customer_id', '=', 'customers.id')
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.email', 'customers.created_at', 'customers.loyalty_balance')
            ->havingRaw('MAX(orders.created_at) IS NULL OR MAX(orders.created_at) < ?', [$cutoff])
            ->select(
                'customers.name', 'customers.phone', 'customers.email', 'customers.created_at', 'customers.loyalty_balance',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw('MAX(orders.created_at) as last_order')
            )
            ->orderBy('customers.name')
            ->limit(1000)
            ->get();

        return [
            'title'   => 'Inactive / Lapsed Customers',
            'range'   => "No order in the last {$days} days",
            'headers' => ['Customer', 'Phone', 'Email', 'Joined', 'Orders', 'Last Order', 'Loyalty Pts'],
            'rows'    => $data->map(fn ($r) => [
                $r->name, $r->phone ?: '—', $r->email ?: '—', $this->fmtDate($r->created_at),
                (int) $r->orders_count, $r->last_order ? $this->fmtDate($r->last_order) : 'Never ordered', (float) $r->loyalty_balance,
            ])->all(),
            'summary' => [
                'Customers'      => $data->count(),
                'Never Ordered'  => $data->where('orders_count', 0)->count(),
            ],
        ];
    }

    private function reportLoyalty(): array
    {
        $data = DB::table('customers')
            ->where('loyalty_balance', '>', 0)
            ->orderByDesc('loyalty_balance')
            ->select('name', 'phone', 'email', 'loyalty_balance')
            ->limit(2000)
            ->get();

        // 25 pts = KES 10  =>  1 pt = KES 0.40
        return [
            'title'   => 'Loyalty Points Balances',
            'range'   => 'Customers with points',
            'headers' => ['Customer', 'Phone', 'Email', 'Points', 'Worth (KES)'],
            'rows'    => $data->map(fn ($r) => [
                $r->name, $r->phone ?: '—', $r->email ?: '—', (float) $r->loyalty_balance, round($r->loyalty_balance * 0.4, 2),
            ])->all(),
            'summary' => [
                'Customers'               => $data->count(),
                'Total Points'            => (float) $data->sum('loyalty_balance'),
                'Outstanding Value (KES)' => round($data->sum('loyalty_balance') * 0.4, 2),
            ],
        ];
    }

    private function reportOutstanding($from, $to, string $rangeLabel): array
    {
        $data = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->where('orders.payment_status', '<>', 'paid')
            ->whereNotIn('orders.status', ['cancelled'])
            ->when($from, fn ($q) => $q->where('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('orders.created_at', '<=', $to))
            ->groupBy('customers.id', 'customers.name', 'customers.phone')
            ->select(
                'customers.name', 'customers.phone',
                DB::raw('COUNT(orders.id) as unpaid_orders'),
                DB::raw('SUM(orders.total_amount) as balance'),
                DB::raw('MIN(orders.created_at) as oldest')
            )
            ->orderByDesc('balance')
            ->limit(500)
            ->get();

        return [
            'title'   => 'Outstanding Balances (Unpaid Orders)',
            'range'   => $rangeLabel,
            'headers' => ['Customer', 'Phone', 'Unpaid Orders', 'Balance Due (KES)', 'Oldest Unpaid Order'],
            'rows'    => $data->map(fn ($r) => [
                $r->name, $r->phone ?: '—', (int) $r->unpaid_orders, (float) $r->balance, $this->fmtDate($r->oldest),
            ])->all(),
            'summary' => [
                'Customers Owing'         => $data->count(),
                'Total Outstanding (KES)' => (float) $data->sum('balance'),
            ],
        ];
    }
}