<x-layouts.admin title="Overview | Admin">

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Js;

    /*
     |--------------------------------------------------------------------------
     | Dashboard data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Assumes tables: orders (id, order_number, customer_id, branch_id, total_amount,
     | status, created_at), customers, branches, expenses (amount, created_at),
     | order_items (order_id, pricing_rule_id, quantity), pricing_rules (id, item_name).
     | Revenue = sum of order totals (cancelled excluded). Adjust the definitions
     | below to match what your /admin/dashboard API calculates.
     */
    $authUser = auth()->user();
    $userName = $authUser->name ?? 'there';
    $isSuper  = ($authUser->role ?? '') === 'super_admin';
    $branchId = $authUser->branch_id ?? null;

    $safe = function (callable $cb, $default) {
        try { return $cb(); } catch (\Throwable $e) { \Log::error('Dashboard query failed: ' . $e->getMessage()); return $default; }
    };

    // Store managers only see their own branch; super admins see everything
    $ordersQ = function () use ($isSuper, $branchId) {
        $q = DB::table('orders');
        if (!$isSuper && $branchId) $q->where('orders.branch_id', $branchId);
        return $q;
    };

    $startToday = now()->startOfDay();
    $startMonth = now()->startOfMonth();
    $doneStatuses = ['delivered', 'completed', 'cancelled'];
    $readyStatuses = ['ready', 'ready_for_pickup', 'ready_for_delivery'];

    $revenue = fn ($from = null) => (float) $ordersQ()
        ->where('orders.status', '!=', 'cancelled')
        ->when($from, fn ($q) => $q->where('orders.created_at', '>=', $from))
        ->sum('orders.total_amount');

    $expenses = fn ($from = null) => (float) $safe(fn () => DB::table('expenses')
        ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
        ->sum('amount'), 0);

    $loadFailed = false;
    $metrics = [
        'active_orders' => 0, 'pending_orders' => 0, 'ready_orders' => 0,
        'today_revenue' => 0, 'month_revenue' => 0, 'total_revenue' => 0,
        'total_expenses' => 0, 'month_expenses' => 0, 'net_profit' => 0, 'month_profit' => 0,
        'total_customers' => 0, 'new_customers_this_month' => 0,
    ];
    $topItems = [];
    $ordersByStatus = [];
    $recentOrders = [];

    try {
        $metrics['active_orders']  = $ordersQ()->whereNotIn('orders.status', $doneStatuses)->count();
        $metrics['pending_orders'] = $ordersQ()->where('orders.status', 'pending')->count();
        $metrics['ready_orders']   = $ordersQ()->whereIn('orders.status', $readyStatuses)->count();

        $metrics['today_revenue'] = $revenue($startToday);
        $metrics['month_revenue'] = $revenue($startMonth);
        $metrics['total_revenue'] = $revenue();

        $metrics['total_expenses'] = $expenses();
        $metrics['month_expenses'] = $expenses($startMonth);
        $metrics['net_profit']     = $metrics['total_revenue'] - $metrics['total_expenses'];
        $metrics['month_profit']   = $metrics['month_revenue'] - $metrics['month_expenses'];

        $ordersByStatus = $ordersQ()->select('orders.status', DB::raw('COUNT(*) as c'))
            ->groupBy('orders.status')->pluck('c', 'status')->map(fn ($c) => (int) $c)->all();

        $recentOrders = $ordersQ()
            ->leftJoin('customers as c', 'c.id', '=', 'orders.customer_id')
            ->leftJoin('branches as b', 'b.id', '=', 'orders.branch_id')
            ->select('orders.id', 'orders.order_number', 'orders.total_amount', 'orders.status', 'orders.created_at',
                     'c.name as customer_name', 'b.name as branch_name')
            ->orderByDesc('orders.created_at')->limit(10)->get()
            ->map(fn ($o) => [
                'id'           => (int) $o->id,
                'order_number' => $o->order_number,
                'total_amount' => (float) $o->total_amount,
                'status'       => (string) $o->status,
                'created_at'   => \Illuminate\Support\Carbon::parse($o->created_at)->toIso8601String(),
                'customer'     => $o->customer_name ? ['name' => $o->customer_name] : null,
                'branch'       => $o->branch_name ? ['name' => $o->branch_name] : null,
            ])->values()->all();
    } catch (\Throwable $e) {
        \Log::error('Dashboard load failed: ' . $e->getMessage());
        $loadFailed = true;
    }

    $metrics['total_customers'] = (int) $safe(fn () => DB::table('customers')->count(), 0);
    $metrics['new_customers_this_month'] = (int) $safe(fn () => DB::table('customers')->where('created_at', '>=', $startMonth)->count(), 0);

    $topItems = $safe(fn () => DB::table('order_items as oi')
        ->join('pricing_rules as pr', 'pr.id', '=', 'oi.pricing_rule_id')
        ->join('orders', 'orders.id', '=', 'oi.order_id')
        ->when(!$isSuper && $branchId, fn ($q) => $q->where('orders.branch_id', $branchId))
        ->select('pr.item_name', DB::raw('SUM(oi.quantity) as total_quantity'))
        ->groupBy('pr.item_name')->orderByDesc('total_quantity')->limit(5)->get()
        ->map(fn ($r) => ['item_name' => $r->item_name, 'total_quantity' => (float) $r->total_quantity])->values()->all(), []);

    $dashboard = [
        'metrics'          => $metrics,
        'top_items'        => $topItems,
        'orders_by_status' => $ordersByStatus,
        'recent_orders'    => $recentOrders,
    ];

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
    $iconPaths = [
        'cash'         => '<rect x="2.5" y="6" width="19" height="12" rx="1.5"/><circle cx="12" cy="12" r="3"/><path d="M6 9v.01M18 15v.01"/>',
        'trend-up'     => '<path d="M3 17l6-6 4 4 8-9"/><path d="M15 6h6v6"/>',
        'clipboard'    => '<rect x="6" y="4" width="12" height="17" rx="1.5"/><rect x="9" y="2.5" width="6" height="3" rx="1"/><path d="M9 11h6M9 15h6"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.3 2.3L15.5 9.5"/>',
        'users'        => '<circle cx="9" cy="8" r="3"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 8.2c1.4.3 2.5 1.5 2.5 3s-1.1 2.7-2.5 3M20 20c0-2.6-1.6-4.7-3.8-5.6"/>',
        'eye'          => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.6"/>',
        'trash'        => '<path d="M4 7h16M9.5 7V4.8c0-.4.4-.8.9-.8h3.2c.5 0 .9.4.9.8V7"/><path d="M6.5 7l.8 12.2c0 .9.8 1.6 1.7 1.6h6c.9 0 1.7-.7 1.7-1.6L17.5 7"/><path d="M10 11v5M14 11v5"/>',
        'arrow-right'  => '<path d="M4 12h16M13 5l7 7-7 7"/>',
        'sun'          => '<circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.4M12 19v2.4M4.6 4.6l1.7 1.7M17.7 17.7l1.7 1.7M2.5 12h2.4M19 12h2.4M4.6 19.4l1.7-1.7M17.7 6.3l1.7-1.7"/>',
        'moon'         => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a6.8 6.8 0 0 0 10.5 10.5z"/>',
        'sparkle'      => '<path d="M12 3.5l1.6 4.3 4.4 1.6-4.4 1.6L12 15.3l-1.6-4.3-4.4-1.6 4.4-1.6L12 3.5z"/><path d="M19 15.5l.7 1.9 1.9.7-1.9.7-.7 1.9-.7-1.9-1.9-.7 1.9-.7.7-1.9z"/>',
        'package'      => '<path d="M4 8l8-4.2L20 8v8l-8 4.2L4 16V8z"/><path d="M4 8l8 4 8-4M12 12v8.2"/>',
        'x'            => '<path d="M6 18L18 6M6 6l12 12"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ];
@endphp

<div class="w-full flex flex-col gap-6 font-sans pb-12 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">

    {{-- Toast host (unified notification toast) --}}
    <div id="toastHost"></div>

    {{-- Load failure --}}
    <div id="failedBox" class="hidden py-16 text-center text-sm font-medium text-red-600">Failed to load dashboard data.</div>

    <div id="dashboardRoot" class="flex flex-col gap-6">

        {{-- GREETING PANEL --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5 p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-start gap-3">
                    <div id="greetIcon" class="w-10 h-10 shrink-0 rounded flex items-center justify-center bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900"></div>
                    <div>
                        <h2 id="greetTitle" class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-white tracking-tight"></h2>
                        <p id="greetDate" class="text-sm text-slate-500 dark:text-slate-400 mt-0.5"></p>
                    </div>
                </div>
            </div>
            <div id="insights" class="hidden p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-3 gap-4"></div>
        </div>

        {{-- METRICS --}}
        <div id="metricCards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"></div>

        {{-- MIDDLE ANALYTICS --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md p-6">
                <div class="flex items-center gap-2 mb-5">
                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['package'] !!}</svg>
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Top Ordered Services</h3>
                </div>
                <div id="topItems" class="space-y-4"></div>
            </div>

            <div class="bg-slate-900 dark:bg-slate-950 border border-slate-800 rounded-md p-6 text-white flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['users'] !!}</svg>
                        <h3 class="text-xs font-medium uppercase tracking-wide text-slate-400">Customer Base</h3>
                    </div>
                    <span id="totalCustomers" class="text-3xl font-semibold tabular-nums block">0</span>
                    <span class="text-sm text-emerald-400 mt-2 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['trend-up'] !!}</svg>
                        <span id="newCustomers">0</span>&nbsp;new this month
                    </span>
                </div>
                <a href="{{ url('/admin/customers') }}" class="text-sm font-medium text-white flex items-center justify-between w-full pt-5 mt-5 border-t border-white/10 hover:text-slate-300 transition-colors">
                    View customer database
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['arrow-right'] !!}</svg>
                </a>
            </div>
        </div>

        {{-- RECENT ORDERS --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md overflow-hidden">
            <div class="p-5 flex flex-col sm:flex-row justify-between sm:items-center gap-3 border-b border-slate-200 dark:border-slate-700">
                <h3 class="text-sm font-semibold text-slate-800 dark:text-white">Recent Orders</h3>

                <div class="flex items-center gap-2">
                    {{-- Visual-only range pills (not wired up in the original either) --}}
                    <div class="hidden md:flex border border-slate-200 dark:border-slate-700 rounded-sm overflow-hidden text-xs font-medium">
                        <span class="px-3 py-1.5 text-slate-500 dark:text-slate-400 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors border-r border-slate-200 dark:border-slate-700">Monthly</span>
                        <span class="px-3 py-1.5 text-slate-500 dark:text-slate-400 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors border-r border-slate-200 dark:border-slate-700">Weekly</span>
                        <span class="px-3 py-1.5 bg-slate-900 dark:bg-indigo-600 text-white cursor-pointer">Today</span>
                    </div>

                    <button type="button" id="bulkDeleteBtn" data-proc
                        class="hidden border border-red-200 dark:border-red-500/30 text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 px-3 py-1.5 rounded-sm text-xs font-medium transition-colors items-center gap-1.5 disabled:opacity-50">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['trash'] !!}</svg>
                        Delete (<span id="bulkCount">0</span>)
                    </button>
                </div>
            </div>

            <div id="ordersTable" class="hidden overflow-x-auto">
                <table class="w-full text-sm text-left whitespace-nowrap">
                    <thead class="text-xs text-slate-500 dark:text-slate-400 font-medium border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40">
                        <tr>
                            <th class="px-4 py-3 w-10 text-center">
                                <input type="checkbox" id="selectAll" class="w-3.5 h-3.5 rounded-sm border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 focus:ring-slate-500 cursor-pointer">
                            </th>
                            <th class="px-4 py-3">Order ID</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ordersBody" class="divide-y divide-slate-100 dark:divide-slate-700/50"></tbody>
                </table>
            </div>

            <div id="ordersEmpty" class="hidden p-12 text-center flex-col items-center">
                <div class="w-12 h-12 border border-slate-200 dark:border-slate-700 rounded-sm flex items-center justify-center text-slate-300 dark:text-slate-500 mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['clipboard'] !!}</svg>
                </div>
                <p class="text-sm text-slate-500 dark:text-slate-400 font-medium">No orders have been placed yet.</p>
            </div>
        </div>
    </div>

    {{-- ORDER DETAILS MODAL --}}
    <div id="orderModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-800 max-w-lg w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                        <span id="mOrderNo"></span>
                        <span id="mStatus" class="px-2 py-0.5 rounded-sm text-[10px] font-medium"></span>
                    </h2>
                    <p id="mDate" class="text-xs text-slate-500 mt-1"></p>
                </div>
                <button type="button" data-action="close-modal" aria-label="Close"
                    class="w-8 h-8 flex items-center justify-center text-slate-500 border border-slate-200 dark:border-slate-600 hover:text-red-600 hover:border-red-300 rounded-sm transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths['x'] !!}</svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-5 flex-1">
                <div class="bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-sm p-4 flex items-center gap-3">
                    <div id="mInitial" class="w-10 h-10 rounded-sm bg-slate-900 dark:bg-slate-700 flex items-center justify-center text-white font-medium text-sm uppercase"></div>
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-0.5">Customer</p>
                        <p id="mCustomer" class="text-sm font-semibold text-slate-900 dark:text-white"></p>
                        <p id="mPhone" class="text-xs text-slate-500"></p>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-3">Order items</h3>
                    <div id="mItems" class="space-y-2.5"></div>
                </div>

                <div class="bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-sm p-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Subtotal</span>
                        <span id="mSubtotal" class="font-medium text-slate-800 dark:text-slate-200 tabular-nums"></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Discount applied</span>
                        <span id="mDiscount" class="font-medium text-emerald-700 dark:text-emerald-400 tabular-nums"></span>
                    </div>
                    <div class="pt-2.5 mt-2.5 border-t border-slate-200 dark:border-slate-700 flex justify-between items-center">
                        <span class="text-sm font-semibold text-slate-900 dark:text-white">Total paid</span>
                        <span id="mTotal" class="text-lg font-semibold text-slate-900 dark:text-white tabular-nums"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Original client used '/admin/dashboard' and '/admin/orders/...' on the API base. Adjust if needed.
    const API_BASE = @json(url('/api/admin'));
    const ICON_PATHS = {!! Js::from($iconPaths) !!};
    const USER_NAME = @json($userName);

    let data = {!! Js::from($dashboard) !!};
    const loadFailed = @json($loadFailed);
    let selected = new Set();
    let isProcessing = false;
    let toastTimer = null;

    const $ = (id) => document.getElementById(id);
    const svg = (name, cls, sw) =>
        `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${sw || 1.6}" stroke-linecap="round" stroke-linejoin="round">${ICON_PATHS[name]}</svg>`;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }
    const num = (v) => Number(v || 0).toLocaleString();

    // ---- Toast -----------------------------------------------------------
    function showToast(type, message) {
        const ok = type === 'success';
        const host = $('toastHost');
        clearTimeout(toastTimer);
        host.innerHTML = `
            <div class="fixed top-6 right-6 z-[60] max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${ok
                ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
                : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'}">
                ${svg(ok ? 'check-circle' : 'alert-circle', 'w-5 h-5 shrink-0')}
                <p class="text-sm font-medium whitespace-pre-line">${esc(message)}</p>
            </div>`;
        toastTimer = setTimeout(() => { host.innerHTML = ''; }, 4000);
    }

    // ---- API -------------------------------------------------------------
    async function apiFetch(path, { method = 'GET', body = null } = {}) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        };
        let payload = null;
        if (body) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
        const res = await fetch(API_BASE + path, { method, headers, body: payload, credentials: 'same-origin' });
        let json = null;
        try { json = await res.json(); } catch (e) { /* non-JSON */ }
        if (!res.ok) { const err = new Error('HTTP ' + res.status); err.status = res.status; err.data = json; throw err; }
        return json;
    }

    async function fetchDashboard() {
        try {
            data = await apiFetch('/dashboard');
            selected = new Set([...selected].filter(id => (data.recent_orders || []).some(o => o.id === id)));
            renderAll();
        } catch (err) {
            console.error('Failed to fetch dashboard', err);
            showToast('error', 'Failed to refresh dashboard.');
        }
    }

    function setProcessing(on) {
        isProcessing = on;
        document.querySelectorAll('[data-proc]').forEach(b => { b.disabled = on; });
    }

    // ---- Helpers ---------------------------------------------------------
    function statusClass(status) {
        switch ((status || '').toLowerCase()) {
            case 'pending':
                return 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20';
            case 'washing':
            case 'processing':
                return 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-500/10 dark:text-blue-400 dark:border-blue-500/20';
            case 'ready_for_pickup':
            case 'ready_for_delivery':
            case 'ready':
                return 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-400 dark:border-indigo-500/20';
            case 'delivered':
            case 'completed':
                return 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20';
            default:
                return 'bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700';
        }
    }

    function formatDate(s) {
        const d = new Date(s);
        if (isNaN(d)) return '';
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    const statusLabel = (s) => String(s || '').replace(/_/g, ' ');

    // ---- Greeting + insights ---------------------------------------------
    function renderGreeting() {
        const hour = new Date().getHours();
        let label, icon;
        if (hour < 5) { label = 'Working late'; icon = 'moon'; }
        else if (hour < 12) { label = 'Good morning'; icon = 'sun'; }
        else if (hour < 17) { label = 'Good afternoon'; icon = 'sun'; }
        else { label = 'Good evening'; icon = 'moon'; }

        $('greetIcon').innerHTML = svg(icon, 'w-5 h-5');
        $('greetTitle').textContent = `${label}, ${USER_NAME}`;
        $('greetDate').textContent = new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
    }

    function renderInsights() {
        const m = data.metrics;
        const list = [];

        list.push(m.today_revenue > 0
            ? `You've taken in KES ${num(m.today_revenue)} today.`
            : 'No revenue recorded yet today.');
        if (m.ready_orders > 0) list.push(`${m.ready_orders} order${m.ready_orders === 1 ? ' is' : 's are'} ready for customer pickup.`);
        if (m.active_orders > 0) list.push(`${m.active_orders} order${m.active_orders === 1 ? ' is' : 's are'} currently in progress.`);
        if (m.month_revenue > 0) list.push(`Month-to-date profit margin is running at ${((m.month_profit / m.month_revenue) * 100).toFixed(0)}%.`);
        if (m.new_customers_this_month > 0) list.push(`${m.new_customers_this_month} new customer${m.new_customers_this_month === 1 ? '' : 's'} joined this month.`);

        const box = $('insights');
        const lines = list.slice(0, 3);
        box.classList.toggle('hidden', lines.length === 0);
        box.innerHTML = lines.map(line => `
            <div class="flex items-start gap-2.5">
                ${svg('sparkle', 'w-4 h-4 mt-0.5 shrink-0 text-slate-400')}
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-snug">${esc(line)}</p>
            </div>`).join('');
    }

    // ---- Metrics ---------------------------------------------------------
    function renderMetrics() {
        const m = data.metrics;
        const ready = m.ready_orders || data.orders_by_status?.ready_for_pickup || 0;
        const cards = [
            { label: "Today's Revenue",  value: `KES ${num(m.today_revenue)}`, icon: 'cash',
              border: 'border-l-slate-800 dark:border-l-slate-300', text: 'text-slate-700 dark:text-slate-200' },
            { label: 'Month Net Profit', value: `KES ${num(m.month_profit)}`, icon: 'trend-up',
              border: 'border-l-emerald-600 dark:border-l-emerald-500', text: 'text-emerald-700 dark:text-emerald-400' },
            { label: 'Active Orders',    value: String(m.active_orders || 0), icon: 'clipboard',
              border: 'border-l-blue-600 dark:border-l-blue-500', text: 'text-blue-700 dark:text-blue-400' },
            { label: 'Ready for Pickup', value: String(ready), icon: 'check-circle',
              border: 'border-l-indigo-600 dark:border-l-indigo-500', text: 'text-indigo-700 dark:text-indigo-400' },
        ];

        $('metricCards').innerHTML = cards.map(c => `
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 border-l-2 ${c.border} rounded-sm p-5 flex items-start justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2">${esc(c.label)}</p>
                    <p class="text-xl font-semibold text-slate-900 dark:text-white tabular-nums">${esc(c.value)}</p>
                </div>
                ${svg(c.icon, 'w-5 h-5 mt-0.5 ' + c.text)}
            </div>`).join('');

        $('totalCustomers').textContent = num(m.total_customers);
        $('newCustomers').textContent = m.new_customers_this_month || 0;
    }

    // ---- Top items -------------------------------------------------------
    function renderTopItems() {
        const items = data.top_items || [];
        if (!items.length) {
            $('topItems').innerHTML = '<p class="text-sm text-slate-500">No items ordered yet.</p>';
            return;
        }
        const max = Number(items[0].total_quantity) || 1;
        $('topItems').innerHTML = items.map(item => {
            const pct = Math.max(0, Math.min(100, (Number(item.total_quantity) / max) * 100));
            return `
            <div>
                <div class="flex justify-between text-sm mb-1.5">
                    <span class="font-medium text-slate-700 dark:text-slate-200">${esc(item.item_name)}</span>
                    <span class="font-medium text-slate-500 dark:text-slate-400 tabular-nums">${esc(item.total_quantity)} qty</span>
                </div>
                <div class="w-full bg-slate-100 dark:bg-slate-700/50 h-1.5 rounded-sm overflow-hidden">
                    <div class="bg-slate-800 dark:bg-indigo-400 h-full rounded-sm transition-all duration-700 ease-out" style="width:${pct}%"></div>
                </div>
            </div>`;
        }).join('');
    }

    // ---- Recent orders ---------------------------------------------------
    function renderOrders() {
        const orders = data.recent_orders || [];
        $('ordersTable').classList.toggle('hidden', orders.length === 0);
        const empty = $('ordersEmpty');
        empty.classList.toggle('hidden', orders.length > 0);
        empty.classList.toggle('flex', orders.length === 0);

        $('ordersBody').innerHTML = orders.map(o => `
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/20 transition-colors">
                <td class="px-4 py-3 text-center">
                    <input type="checkbox" class="js-select-one w-3.5 h-3.5 rounded-sm border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 focus:ring-slate-500 cursor-pointer" data-id="${o.id}">
                </td>
                <td class="px-4 py-3">
                    <span class="font-medium text-slate-800 dark:text-indigo-400 bg-slate-50 dark:bg-indigo-500/10 border border-slate-200 dark:border-transparent px-2 py-1 rounded-sm text-xs">${esc(o.order_number || '#ORD-' + o.id)}</span>
                </td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-sm bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-slate-500 font-medium text-xs uppercase">${esc((o.customer?.name || 'W')[0])}</div>
                        <span class="font-medium text-slate-800 dark:text-white">${esc(o.customer?.name || 'Walk-in Customer')}</span>
                    </div>
                </td>
                <td class="px-4 py-3 text-slate-500 dark:text-slate-400">${esc(formatDate(o.created_at))}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-1 rounded-sm text-[11px] font-medium ${statusClass(o.status)}">${esc(statusLabel(o.status))}</span>
                </td>
                <td class="px-4 py-3 text-right text-slate-900 dark:text-white font-semibold tabular-nums">+KES ${esc(num(o.total_amount))}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center justify-center gap-1.5">
                        <button type="button" data-action="view" data-id="${o.id}" title="View order details"
                            class="w-8 h-8 flex items-center justify-center text-slate-500 border border-slate-200 dark:border-slate-600 hover:text-slate-900 hover:border-slate-400 dark:hover:text-white rounded-sm transition-colors">${svg('eye', 'w-4 h-4')}</button>
                        <button type="button" data-action="delete" data-id="${o.id}" data-proc title="Delete order"
                            class="w-8 h-8 flex items-center justify-center text-slate-500 border border-slate-200 dark:border-slate-600 hover:text-red-600 hover:border-red-300 dark:hover:text-red-400 rounded-sm transition-colors disabled:opacity-50">${svg('trash', 'w-4 h-4')}</button>
                    </div>
                </td>
            </tr>`).join('');

        document.querySelectorAll('#ordersBody [data-proc]').forEach(b => { b.disabled = isProcessing; });
        syncSelection();
    }

    function syncSelection() {
        const orders = data.recent_orders || [];
        document.querySelectorAll('.js-select-one').forEach(cb => { cb.checked = selected.has(Number(cb.dataset.id)); });
        $('selectAll').checked = orders.length > 0 && selected.size === orders.length;
        $('bulkCount').textContent = selected.size;
        const btn = $('bulkDeleteBtn');
        btn.classList.toggle('hidden', selected.size === 0);
        btn.classList.toggle('flex', selected.size > 0);
    }

    function renderAll() {
        renderGreeting();
        renderInsights();
        renderMetrics();
        renderTopItems();
        renderOrders();
    }

    // ---- Actions ---------------------------------------------------------
    async function deleteOrder(id) {
        if (!confirm('Are you sure you want to delete this order? This action cannot be undone.')) return;
        setProcessing(true);
        try {
            await apiFetch('/orders/' + id, { method: 'DELETE' });
            selected.delete(id);
            showToast('success', 'Order deleted successfully.');
            await fetchDashboard();
        } catch (err) {
            showToast('error', 'Failed to delete order.');
        } finally {
            setProcessing(false);
        }
    }

    async function bulkDelete() {
        if (selected.size === 0 || isProcessing) return;
        if (!confirm(`Are you sure you want to delete ${selected.size} selected orders?`)) return;
        setProcessing(true);
        try {
            await apiFetch('/orders/bulk-delete', { method: 'POST', body: { ids: [...selected] } });
            selected.clear();
            showToast('success', 'Selected orders deleted successfully.');
            await fetchDashboard();
        } catch (err) {
            showToast('error', 'Failed to delete selected orders.');
        } finally {
            setProcessing(false);
        }
    }

    async function viewOrder(id) {
        try {
            const o = await apiFetch('/orders/' + id);
            const total = Number(o.total_amount || 0);
            const discount = Number(o.discount || 0);

            $('mOrderNo').textContent = o.order_number || '';
            const st = $('mStatus');
            st.textContent = statusLabel(o.status);
            st.className = 'px-2 py-0.5 rounded-sm text-[10px] font-medium ' + statusClass(o.status);
            $('mDate').textContent = formatDate(o.created_at);

            $('mInitial').textContent = (o.customer?.name || 'W')[0];
            $('mCustomer').textContent = o.customer?.name || 'Walk-in Customer';
            $('mPhone').textContent = o.customer?.phone || 'No phone provided';

            const items = o.items || [];
            $('mItems').innerHTML = items.length ? items.map(item => `
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-700/50 pb-2.5 last:border-0">
                    <div>
                        <p class="font-medium text-slate-800 dark:text-slate-200 text-sm">${esc(item.pricing_rule?.item_name || 'Service Item')}</p>
                        <p class="text-xs text-slate-500">${esc(item.quantity)} x KES ${esc(num(item.unit_price))}</p>
                    </div>
                    <p class="font-semibold text-slate-900 dark:text-white text-sm tabular-nums">KES ${esc(num(item.subtotal))}</p>
                </div>`).join('') : '<p class="text-sm text-slate-500 italic">No items found.</p>';

            $('mSubtotal').textContent = 'KES ' + (total + discount).toLocaleString();
            $('mDiscount').textContent = '- KES ' + discount.toLocaleString();
            $('mTotal').textContent = 'KES ' + total.toLocaleString();

            const m = $('orderModal');
            m.classList.remove('hidden');
            m.classList.add('flex');
        } catch (err) {
            showToast('error', 'Failed to load order details.');
        }
    }

    function closeModal() {
        const m = $('orderModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    // ---- Event wiring ----------------------------------------------------
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action]');
        if (!el) return;
        const id = Number(el.dataset.id);
        switch (el.dataset.action) {
            case 'view': viewOrder(id); break;
            case 'delete': deleteOrder(id); break;
            case 'close-modal': closeModal(); break;
        }
    });

    $('bulkDeleteBtn').addEventListener('click', bulkDelete);

    document.addEventListener('change', (e) => {
        if (e.target.id === 'selectAll') {
            selected = e.target.checked ? new Set((data.recent_orders || []).map(o => o.id)) : new Set();
            syncSelection();
        } else if (e.target.classList.contains('js-select-one')) {
            const id = Number(e.target.dataset.id);
            if (selected.has(id)) selected.delete(id); else selected.add(id);
            syncSelection();
        }
    });

    // ---- Boot (data already inlined – no loading state) ------------------
    if (loadFailed) {
        $('dashboardRoot').classList.add('hidden');
        $('failedBox').classList.remove('hidden');
    } else {
        renderAll();
    }
})();
</script>

</x-layouts.admin>