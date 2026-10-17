<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CustomerController extends Controller
{
    /**
     * 1. List and Search Customers (CRM Dashboard)
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $customers = Customer::withCount('orders')
            ->withSum(['orders as total_spent' => function($q) {
                // Only sum up orders that are actually paid for
                $q->where('payment_status', 'paid');
            }], 'total_amount')
            ->when($search, function ($query, $search) {
                // SECURITY FIX: Wrap 'orWhere' in a closure so it doesn't break global scopes
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50); // Show 50 per page for a better CRM experience

        // Transform collection items to ensure numeric defaults for counts/sums
        $customers->getCollection()->transform(function ($customer) {
            $customer->orders_count = (int) ($customer->orders_count ?? 0);
            $customer->total_spent = (float) ($customer->total_spent ?? 0);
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
                'orders' => function($query) {
                    $query->latest(); // Ensure order history shows newest first
                }, 
                'orders.items.pricingRule.serviceType', 
                'orders.branch'
            ])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function($q) {
                $q->where('payment_status', 'paid');
            }], 'total_amount')
            ->findOrFail($id);

        return response()->json($customer);
    }

    /**
     * 3. Manually Adjust Loyalty Points (Add/Deduct or Give Bonus)
     */
    public function adjustLoyalty(Request $request, $id)
    {
        $validated = $request->validate([
            'action' => 'required|in:add,subtract,set',
            'points' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:255'
        ]);

        $customer = Customer::findOrFail($id);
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
            'admin_id'    => auth()->id() ?? 'System'
        ]);

        return response()->json([
            'message' => 'Loyalty points updated successfully.',
            'new_balance' => $customer->fresh()->loyalty_balance
        ]);
    }

    /**
     * 4. Export Contacts (Extract Phones and Emails for Marketing)
     */
    public function exportContacts()
    {
        // The frontend React code handles the CSV conversion.
        // We just need to feed it a clean array of all customers.
        $contacts = Customer::select('id', 'name', 'phone', 'email', 'loyalty_balance', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json($contacts);
    }

    /**
     * 5. POS Lookup (Used by the POS Checkout page)
     * Rapidly checks if a phone number belongs to an existing customer.
     */
    public function lookup(Request $request)
    {
        $phone = $request->query('phone');
        
        if (!$phone) {
            return response()->json(['exists' => false]);
        }

        // Clean lookup to see if any customer matches the phone string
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
}