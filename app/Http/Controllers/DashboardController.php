<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Safely determine if user has full system-wide permissions
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') 
            ? $user->isSuperAdmin() 
            : ($user->role === 'super_admin');

        $isAdmin = method_exists($user, 'isAdmin') 
            ? $user->isAdmin() 
            : ($user->role === 'admin');

        // Super Admin can view all or filter by request; Store Manager (Admin) & Staff are restricted to their branch
        $branchId = ($isSuperAdmin) ? $request->input('branch_id') : $user->branch_id;

        $query = Order::query();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // ==========================================
        // 1. CORE & FINANCIAL METRICS
        // ==========================================
        
        // Order Counts
        $activeOrdersCount = (clone $query)->whereNotIn('status', ['delivered', 'cancelled'])->count();
        $pendingOrders = (clone $query)->whereIn('status', ['received', 'washing', 'drying', 'ironing'])->count();
        $readyOrders = (clone $query)->whereIn('status', ['ready_for_pickup', 'ready_for_delivery'])->count();

        // Revenue (Dynamically updates the moment payment_status becomes 'paid')
        $totalRevenue = (clone $query)->where('payment_status', 'paid')->sum('total_amount');
        $todayRevenue = (clone $query)->where('payment_status', 'paid')->whereDate('created_at', $today)->sum('total_amount');
        $monthRevenue = (clone $query)->where('payment_status', 'paid')->where('created_at', '>=', $thisMonth)->sum('total_amount');

        // Expenses & Profit
        $totalExpenses = Expense::sum('amount');
        $monthExpenses = Expense::where('expense_date', '>=', $thisMonth)->sum('amount');
        
        $netProfit = $totalRevenue - $totalExpenses;
        $monthProfit = $monthRevenue - $monthExpenses;

        // Customer Metrics (Tracks total signed up users)
        $totalCustomers = Customer::count();
        $newCustomersThisMonth = Customer::where('created_at', '>=', $thisMonth)->count();

        // ==========================================
        // 2. ANALYTICS GRAPHS (Last 30 Days & Trends)
        // ==========================================

        // Sales Graph (Last 30 Days) - Only tracks Paid Orders
        $salesData = (clone $query)
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as total')
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Busy Day Metrics
        $busyDays = (clone $query)
            ->selectRaw('DAYNAME(created_at) as day, COUNT(*) as total_orders')
            ->groupBy('day')
            ->orderByRaw("FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')")
            ->get();

        // Busy Hour Metrics
        $busyHours = (clone $query)
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as total_orders')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        // Top 5 Most Ordered Items (Branch Aware)
        $topItemsQuery = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('pricing_rules', 'order_items.pricing_rule_id', '=', 'pricing_rules.id')
            ->join('service_types', 'pricing_rules.service_type_id', '=', 'service_types.id')
            // FIXED: Using item_name instead of name for pricing_rules
            ->selectRaw('CONCAT(service_types.name, " (", pricing_rules.item_name, ")") as item_name, SUM(order_items.quantity) as total_quantity');
        
        if ($branchId) {
            $topItemsQuery->where('orders.branch_id', $branchId);
        }
        
        $topItems = $topItemsQuery->whereNotIn('orders.status', ['cancelled'])
            // FIXED: Grouping by absolute column names to prevent SQL strict mode errors
            ->groupBy('service_types.name', 'pricing_rules.item_name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        // ==========================================
        // 3. STATUS BREAKDOWNS & RECENT DATA
        // ==========================================

        // Orders Grouped by Status
        $ordersByStatus = (clone $query)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // Recent Orders List
        $recentOrders = (clone $query)
            ->with(['customer', 'branch'])
            ->latest()
            ->take(5)
            ->get();

        // Branch Performance (Calculated for Super Admin or Business Owner Admin viewing all branches)
        $branchPerformance = [];
        if (($isSuperAdmin || $isAdmin) && !$branchId) {
            $branchPerformance = Branch::withCount(['orders' => function($q) use ($thisMonth) {
                $q->where('created_at', '>=', $thisMonth);
            }])
            ->withSum(['orders as total_revenue' => function($q) use ($thisMonth) {
                $q->where('payment_status', 'paid')->where('created_at', '>=', $thisMonth);
            }], 'total_amount')
            ->get();
        }

        // ==========================================
        // 4. RETURN JSON RESPONSE
        // ==========================================
        return response()->json([
            'metrics' => [
                'active_orders' => $activeOrdersCount,
                'pending_orders' => $pendingOrders,
                'ready_orders' => $readyOrders,
                
                'today_revenue' => $todayRevenue,
                'month_revenue' => $monthRevenue,
                'total_revenue' => $totalRevenue,
                
                'total_expenses' => $totalExpenses,
                'month_expenses' => $monthExpenses,
                
                'net_profit' => $netProfit,
                'month_profit' => $monthProfit,
                
                'total_customers' => $totalCustomers,
                'new_customers_this_month' => $newCustomersThisMonth,
            ],
            'sales_graph' => $salesData,
            'busy_days' => $busyDays,
            'busy_hours' => $busyHours,
            'top_items' => $topItems,
            'orders_by_status' => $ordersByStatus,
            'recent_orders' => $recentOrders,
            'branch_performance' => $branchPerformance
        ]);
    }
}