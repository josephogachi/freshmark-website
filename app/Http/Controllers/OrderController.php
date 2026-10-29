<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PricingRule;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AdminNewOrderAlert;
use App\Notifications\NewOrderNotification;
use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class OrderController extends Controller
{
    /** Conversion rate: 25 points = KES 10  =>  1 point = KES 0.40 */
    private const POINT_VALUE = 0.40;

    /** Orders in these statuses are finished and drop off the tracker */
    private const DONE_STATUSES = ['delivered', 'cancelled'];

    /** Pickup zone (used only while PICKUP_GEOFENCE is on) */
    private const SHOP_LAT       = -1.4706;   // Kitengela
    private const SHOP_LNG       = 36.9660;
    private const MAX_RADIUS_KM  = 8.0;

    /* ------------------------------------------------------------------
     |  Helpers
     | ------------------------------------------------------------------ */

    /**
     * First branch that actually exists. The old code hard-coded branch_id = 1, which breaks the
     * foreign key on any database where branch 1 hasn't been created (fresh installs, SQLite dev DBs).
     */
    private function defaultBranchId(): ?int
    {
        $id = DB::table('branches')->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    /** Store managers / staff only see their own branch; super admins see everything. */
    private function isBranchRestricted(Request $request): bool
    {
        $user = $request->user();

        return $user && ($user->role ?? null) !== 'super_admin' && ! empty($user->branch_id);
    }

    private function scopedOrders(Request $request, array $with = []): Builder
    {
        $query = Order::with($with);

        if ($this->isBranchRestricted($request)) {
            $query->where('branch_id', $request->user()->branch_id);
        }

        return $query;
    }

    /** The signed-in customer (session guard "customer"), never the staff user. */
    private function currentCustomer(Request $request): ?Customer
    {
        $customer = $request->user('customer');

        return $customer instanceof Customer ? $customer : null;
    }

    /** Is the pickup-zone rule switched on? (PICKUP_GEOFENCE in .env, see config/freshmark.php) */
    private function geofenceEnabled(): bool
    {
        return (bool) config('freshmark.pickup_geofence', true);
    }

    /** Great-circle distance in km between the shop and a point. */
    private function distanceFromShopKm(float $lat, float $lng): float
    {
        $latFrom = deg2rad(self::SHOP_LAT);
        $lonFrom = deg2rad(self::SHOP_LNG);
        $latTo   = deg2rad($lat);
        $lonTo   = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $angle * 6371;
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-' . strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    private function uniqueBarcode(): string
    {
        do {
            $barcode = 'BAR-' . time() . random_int(10, 99);
        } while (Order::where('tracking_barcode', $barcode)->exists());

        return $barcode;
    }

    /**
     * Cashback % from settings (key/value table). A problem reading settings must never block
     * an order from being created, so fall back to 5%.
     */
    private function cashbackPercentage(): float
    {
        try {
            return (float) (Setting::where('key', 'loyalty_cashback_percentage')->value('value') ?? 5);
        } catch (Throwable $e) {
            Log::warning('Could not read loyalty_cashback_percentage, using 5%: ' . $e->getMessage());

            return 5.0;
        }
    }

    /** Log the real exception; only expose its message to the client when APP_DEBUG is on. */
    private function failure(string $message, Throwable $e, string $context): JsonResponse
    {
        Log::error($context . ': ' . $e->getMessage(), ['exception' => $e]);

        return response()->json([
            'message' => $message,
            'error'   => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }

    /* ------------------------------------------------------------------
     |  Customer-facing
     | ------------------------------------------------------------------ */

    public function customerOrders(Request $request)
    {
        $customer = $this->currentCustomer($request);

        if (! $customer) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $orders = Order::with(['items.pricingRule.serviceType', 'branch'])
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();

        return response()->json($orders);
    }

        public function storeOnlineOrder(Request $request)
    {
        $customer = $this->currentCustomer($request);

        if (! $customer) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $geofence = $this->geofenceEnabled();

        $request->validate([
            'collection_time'         => 'required|date',
            'delivery_address'        => 'required|string|max:255',
            'latitude'                => ($geofence ? 'required' : 'nullable') . '|numeric|between:-90,90',
            'longitude'               => ($geofence ? 'required' : 'nullable') . '|numeric|between:-180,180',
            'delivery_method'         => 'nullable|in:pickup,delivery',
            // Only "pay on delivery / pickup" is available for now
            'payment_method'          => 'nullable|in:pay_on_delivery',
            'use_loyalty_points'      => 'nullable|boolean',
            'items'                   => 'required|array|min:1',
            'items.*.pricing_rule_id' => 'required|exists:pricing_rules,id',
            'items.*.quantity'        => 'required|integer|min:1',
        ]);

        $paymentMethod = $request->input('payment_method', 'pay_on_delivery');

        // SERVER-SIDE GEOFENCING (skipped in testing mode: PICKUP_GEOFENCE=false)
        $distanceKm = null;
        if ($request->filled('latitude') && $request->filled('longitude')) {
            $distanceKm = $this->distanceFromShopKm((float) $request->latitude, (float) $request->longitude);
        }

        if ($geofence && $distanceKm !== null && $distanceKm > self::MAX_RADIUS_KM) {
            return response()->json([
                'message' => 'Pickup location is outside our Kitengela service zone (' . round($distanceKm, 1) . ' km away).',
            ], 422);
        }

        $branchId = $this->defaultBranchId();
        if (! $branchId) {
            return response()->json([
                'message' => 'No branch is set up yet. Create a branch (Manage Branches) and assign your account to it, then try again.',
            ], 422);
        }

        try {
            $order = DB::transaction(function () use ($request, $distanceKm, $branchId, $customer, $geofence, $paymentMethod) {
                $customer = Customer::lockForUpdate()->findOrFail($customer->id);

                $rules = PricingRule::whereIn('id', collect($request->items)->pluck('pricing_rule_id'))
                    ->get()
                    ->keyBy('id');

                $subtotal       = 0;
                $orderItemsData = [];

                foreach ($request->items as $item) {
                    $pricing   = $rules->get($item['pricing_rule_id']);
                    $lineTotal = $pricing->price * $item['quantity'];
                    $subtotal += $lineTotal;

                    $orderItemsData[] = [
                        'pricing_rule_id' => $pricing->id,
                        'quantity'        => $item['quantity'],
                        'unit_price'      => $pricing->price,
                        'subtotal'        => $lineTotal,
                    ];
                }

                $discount = 0;
                if ($request->boolean('use_loyalty_points') && $customer->loyalty_balance > 0) {
                    $maxPossibleDiscount = $customer->loyalty_balance * self::POINT_VALUE;
                    $discount            = round(min($subtotal, $maxPossibleDiscount), 2);
                    $pointsToDeduct      = min((float) $customer->loyalty_balance, $discount / self::POINT_VALUE);

                    if ($pointsToDeduct > 0) {
                        $customer->decrement('loyalty_balance', $pointsToDeduct);
                    }
                }

                $totalAmount = max(0, $subtotal - $discount);

                $notes = [];
                if ($distanceKm !== null) {
                    $notes[] = 'Distance: ' . round($distanceKm, 1) . 'km.';
                }
                if ($request->filled('latitude') && $request->filled('longitude')) {
                    $notes[] = 'GPS: ' . $request->latitude . ',' . $request->longitude . '.';
                }
                if (! $geofence) {
                    $notes[] = '[Testing mode: pickup zone not enforced.]';
                }
                $notes[] = 'Payment: pay on delivery/pickup.';
                $notes[] = 'Address: ' . $request->delivery_address;

                $order = Order::create([
                    'order_number'         => $this->uniqueOrderNumber(),
                    'tracking_barcode'     => $this->uniqueBarcode(),
                    'customer_id'          => $customer->id,
                    'branch_id'            => $branchId,
                    'status'               => 'received',
                    'payment_status'       => 'unpaid',
                    'payment_method'       => $paymentMethod,
                    'delivery_method'      => $request->delivery_method ?? 'delivery',
                    'total_amount'         => $totalAmount,
                    'discount'             => $discount,
                    'collection_time'      => $request->collection_time,
                    'special_instructions' => implode(' ', $notes),
                ]);

                $order->items()->createMany($orderItemsData);

                return $order->load(['customer', 'items.pricingRule.serviceType', 'branch']);
            });
        } catch (Throwable $e) {
            return $this->failure('Failed to place order.', $e, 'Online order failed');
        }

        // The order is saved. A notification or mail problem must NOT make the customer think it failed.
        $details = [
            'distance_km'    => $distanceKm !== null ? round($distanceKm, 1) : null,
            'latitude'       => $request->filled('latitude') ? (float) $request->latitude : null,
            'longitude'      => $request->filled('longitude') ? (float) $request->longitude : null,
            'pickup_address' => (string) $request->delivery_address,
            'testing_mode'   => ! $geofence,
        ];

        try {
            $usersToNotify = User::where(function ($query) use ($order) {
                $query->where('branch_id', $order->branch_id)
                    ->whereIn('role', ['admin', 'frontdesk', 'staff']);
            })->orWhere('role', 'super_admin')->get();

            if ($usersToNotify->isNotEmpty()) {
                Notification::send($usersToNotify, new NewOrderNotification($order));
            }
        } catch (Throwable $e) {
            Log::warning('Online order saved but in-app notification failed: ' . $e->getMessage());
        }

        try {
            Notification::route('mail', config('freshmark.order_alert_email'))
                ->notify(new AdminNewOrderAlert($order, $details));
        } catch (Throwable $e) {
            Log::warning('Online order saved but the alert email failed: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Online order placed successfully',
            'order'   => $order,
        ], 201);
    }
    /* ------------------------------------------------------------------
     |  Staff / POS
     | ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        $query = $this->scopedOrders($request, ['customer', 'items.pricingRule.serviceType']);

        // ?active=1 -> only orders still being worked on (what the Operations Tracker needs)
        if ($request->boolean('active')) {
            $query->whereNotIn('status', self::DONE_STATUSES);
        }

        return response()->json($query->latest()->get());
    }

    public function lookupCustomer(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $customer = Customer::where('phone', $request->phone)->first();

        if ($customer) {
            return response()->json([
                'exists'          => true,
                'name'            => $customer->name,
                'loyalty_balance' => $customer->loyalty_balance,
                'referral_code'   => $customer->referral_code,
            ]);
        }

        return response()->json(['exists' => false]);
    }

    public function storePOSOrder(Request $request)
    {
        $request->validate([
            'customer_name'           => 'required|string|max:255',
            'customer_phone'          => 'required|string|max:20',
            'payment_method'          => 'required|in:cash,mpesa,card',
            'payment_status'          => 'required|in:paid,unpaid',
            'delivery_method'         => 'required|in:pickup,delivery',
            'friend_referral_code'    => 'nullable|string',
            'use_loyalty_balance'     => 'boolean',
            'collection_time'         => 'nullable|date',
            'items'                   => 'required|array|min:1',
            // 'exists' so an unknown item fails loudly instead of being silently skipped
            'items.*.pricing_rule_id' => 'required|integer|exists:pricing_rules,id',
            'items.*.quantity'        => 'required|integer|min:1',
        ]);

        // Every order belongs to a branch. Fail with a clear message instead of a raw SQL error.
        $branchId = $request->user()->branch_id ?? $this->defaultBranchId();
        if (! $branchId) {
            return response()->json([
                'message' => 'No branch is set up yet. Create a branch (Manage Branches) and assign your account to it, then try again.',
            ], 422);
        }

        try {
            $order = DB::transaction(function () use ($request, $branchId) {
                $customer = Customer::where('phone', $request->customer_phone)->lockForUpdate()->first();

                if (! $customer) {
                    $customer = Customer::create([
                        'name'            => $request->customer_name,
                        'phone'           => $request->customer_phone,
                        'password'        => Hash::make(Str::random(12)),
                        'referral_code'   => strtoupper(Str::random(6)),
                        'loyalty_balance' => 0,
                    ]);

                    if ($request->friend_referral_code) {
                        $referrer = Customer::where('referral_code', strtoupper(trim($request->friend_referral_code)))->first();
                        if ($referrer) {
                            // Award 25 points when a friend uses the referral code
                            $referrer->increment('loyalty_balance', 25);
                        }
                    }
                }

                $rules = PricingRule::whereIn('id', collect($request->items)->pluck('pricing_rule_id'))
                    ->get()
                    ->keyBy('id');

                $subtotal       = 0;
                $orderItemsData = [];

                foreach ($request->items as $item) {
                    $pricingRule = $rules->get($item['pricing_rule_id']);
                    $itemTotal   = $pricingRule->price * $item['quantity'];
                    $subtotal   += $itemTotal;

                    $orderItemsData[] = [
                        'pricing_rule_id' => $pricingRule->id,
                        'quantity'        => $item['quantity'],
                        'unit_price'      => $pricingRule->price,
                        'subtotal'        => $itemTotal,
                    ];
                }

                $discount = 0;
                if ($request->boolean('use_loyalty_balance') && $customer->loyalty_balance > 0) {
                    $maxPossibleDiscount = $customer->loyalty_balance * self::POINT_VALUE;
                    $discount            = round(min($subtotal, $maxPossibleDiscount), 2);
                    $pointsToDeduct      = min((float) $customer->loyalty_balance, $discount / self::POINT_VALUE);

                    $customer->decrement('loyalty_balance', $pointsToDeduct);
                }

                $totalAmount   = max(0, $subtotal - $discount);
                $paymentStatus = $request->payment_status;

                $order = Order::create([
                    'order_number'     => $this->uniqueOrderNumber(),
                    'customer_id'      => $customer->id,
                    'branch_id'        => $branchId,
                    'total_amount'     => $totalAmount,
                    'discount'         => $discount,
                    'payment_method'   => $request->payment_method,
                    'payment_status'   => $paymentStatus,
                    'delivery_method'  => $request->delivery_method,
                    'status'               => 'pending_pickup',
                    'collection_time'  => $request->collection_time ?? now()->addDays(2),
                    'tracking_barcode' => $this->uniqueBarcode(),
                ]);

                $order->items()->createMany($orderItemsData);

                // Award loyalty ONLY if they were marked as PAID at checkout
                if ($paymentStatus === 'paid') {
                    $pointsEarned = round(($order->total_amount * $this->cashbackPercentage()) / 100, 2);
                    if ($pointsEarned > 0) {
                        $customer->increment('loyalty_balance', $pointsEarned);
                    }
                }

                return $order->load(['customer', 'items.pricingRule.serviceType']);
            });

            return response()->json([
                'message' => 'Order created successfully',
                'order'   => $order,
            ], 201);
        } catch (Throwable $e) {
            return $this->failure('Failed to create order.', $e, 'POS order failed');
        }
    }

    public function markAsPaid(Request $request, $id)
    {
        $request->validate([
            'payment_method' => 'required|string',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $id) {
                $order = $this->scopedOrders($request, ['customer'])->lockForUpdate()->findOrFail($id);

                // Without this guard, calling it twice would reward the customer twice
                if ($order->payment_status === 'paid') {
                    return null;
                }

                $order->payment_status = 'paid';
                $order->payment_method = $request->payment_method;
                $order->save();

                if ($order->customer) {
                    $pointsEarned = round(($order->total_amount * $this->cashbackPercentage()) / 100, 2);
                    if ($pointsEarned > 0) {
                        $order->customer->increment('loyalty_balance', $pointsEarned);
                    }
                }

                return $order;
            });
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }

            return $this->failure('Failed to mark order as paid.', $e, 'markAsPaid failed');
        }

        if ($order === null) {
            return response()->json(['message' => 'Order is already marked as paid.'], 409);
        }

        return response()->json(['message' => 'Order marked as paid and loyalty rewarded', 'order' => $order]);
    }

    public function scanBarcode(Request $request, $barcode)
    {
        $order = $this->scopedOrders($request, ['items.pricingRule.serviceType', 'customer', 'branch'])
            ->where('tracking_barcode', $barcode)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found for this barcode'], 404);
        }

        return response()->json($order);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending_pickup,picked_up,received,washing,drying,ironing,ready_for_pickup,ready_for_delivery,delivered,cancelled',
        ]);

        $order = $this->scopedOrders($request, ['customer'])->findOrFail($id);

        $order->update([
            'status' => $request->status,
        ]);

        try {
            if (in_array($request->status, ['ready_for_pickup', 'ready_for_delivery', 'delivered']) && $order->customer && $order->customer->phone) {
                $whatsAppService = app(WhatsAppService::class);
                $phone   = preg_replace('/^0/', '254', $order->customer->phone);
                $message = '';

                if ($request->status === 'ready_for_pickup') {
                    $message = "Hello {$order->customer->name}, your laundry order {$order->order_number} is ready for pickup! \n\nAmount due: KES {$order->total_amount}. \n\nYou can now drop by our store. Thank you!";
                } elseif ($request->status === 'ready_for_delivery') {
                    $message = "Hello {$order->customer->name}, your laundry order {$order->order_number} is ready for delivery! \n\nAmount due: KES {$order->total_amount}. \n\nOur rider will contact you shortly. Thank you!";
                } elseif ($request->status === 'delivered') {
                    $message = "Hello {$order->customer->name}, your laundry order {$order->order_number} has been completed. Thank you for choosing Freshmark Dry Cleaners!";
                }

                if ($message !== '') {
                    $whatsAppService->sendMessage($phone, $message);
                }
            }
        } catch (Throwable $e) {
            Log::warning('WhatsApp notification failed during status update: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Order status updated to ' . $order->status,
            'order'   => $order,
        ]);
    }

    public function show(Request $request, $id)
    {
        $order = $this->scopedOrders($request, ['customer', 'items.pricingRule.serviceType', 'branch'])->findOrFail($id);

        return response()->json($order);
    }

    public function destroy(Request $request, $id)
    {
        $order = $this->scopedOrders($request)->findOrFail($id);

        DB::transaction(function () use ($order) {
            $order->items()->delete();
            $order->delete();
        });

        return response()->json(['message' => 'Order deleted successfully']);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array',
            'ids.*' => 'integer|exists:orders,id',
        ]);

        // Only orders this user is allowed to touch
        $ids = $this->scopedOrders($request)->whereIn('id', $request->ids)->pluck('id');

        DB::transaction(function () use ($ids) {
            DB::table('order_items')->whereIn('order_id', $ids)->delete();
            Order::whereIn('id', $ids)->delete();
        });

        return response()->json(['message' => 'Selected orders deleted successfully']);
    }
}