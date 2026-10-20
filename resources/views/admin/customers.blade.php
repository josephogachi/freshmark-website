<x-layouts.admin title="Customer CRM & Loyalty | Admin">

@php
    // Fetch customers and aggregate their order data directly
    try {
        $customers = \Illuminate\Support\Facades\DB::table('customers')
            ->leftJoin('orders', 'customers.id', '=', 'orders.customer_id')
            ->select(
                'customers.id',
                'customers.name',
                'customers.email',
                'customers.phone',
                'customers.loyalty_balance',
                'customers.created_at',
                \Illuminate\Support\Facades\DB::raw('COUNT(orders.id) as orders_count'),
                \Illuminate\Support\Facades\DB::raw('SUM(orders.total_amount) as total_spent')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.phone', 'customers.loyalty_balance', 'customers.created_at')
            ->orderBy('customers.created_at', 'desc')
            ->get();
    } catch (\Throwable $e) {
        \Log::error('Customers CRM load failed: ' . $e->getMessage());
        $customers = collect([]);
    }
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-[70] flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4">
        <div id="toastIconSuccess" class="hidden text-emerald-600 dark:text-emerald-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" /><path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <div id="toastIconError" class="hidden text-red-600 dark:text-red-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200"></p>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke-linecap="round" stroke-linejoin="round" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Customer CRM & Loyalty
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Manage client profiles, review spending, and adjust loyalty balances (Conversion: 25 pts = KES 10).</p>
        </div>
        <div class="flex items-center gap-3">
            <button id="bulkDeleteBtn" onclick="handleBulkDelete()" class="hidden bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap disabled:opacity-50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2M10 11v6M14 11v6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <span id="bulkDeleteText">Delete Selected (0)</span>
            </button>
            <button onclick="handleExportContacts()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Export Contacts (CSV)
            </button>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-md border border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-center gap-4">
        <div class="relative flex-1 w-full">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 21l-4.35-4.35M19 11a8 8 0 11-16 0 8 8 0 0116 0z" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
            <input
                type="text"
                id="searchInput"
                placeholder="Search by name, phone number (07...), or email..."
                class="w-full pl-9 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-slate-100"
            />
        </div>

        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Filter:</span>
                <select id="filterSelect" class="border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2 text-xs font-medium outline-none focus:ring-1 focus:ring-slate-400 text-slate-700 dark:text-slate-200">
                    <option value="all">All Customers</option>
                    <option value="has_points">Has Loyalty Points</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Sort:</span>
                <select id="sortSelect" class="border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2 text-xs font-medium outline-none focus:ring-1 focus:ring-slate-400 text-slate-700 dark:text-slate-200">
                    <option value="newest">Newest Joined</option>
                    <option value="spend_high">Highest Lifetime Spend</option>
                    <option value="loyalty_high">Highest Loyalty Balance</option>
                    <option value="orders_high">Most Orders</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Customers Table -->
    <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div id="emptyState" class="hidden p-12 text-center">
            <svg class="mx-auto h-10 w-10 text-slate-300 dark:text-slate-600 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke-linecap="round" stroke-linejoin="round" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <p class="text-slate-700 dark:text-slate-300 font-medium text-sm">No customers found.</p>
            <p class="text-xs text-slate-500 mt-1">Try adjusting your search criteria or filters.</p>
        </div>

        <div id="tableContainer" class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/40 text-[10px] uppercase font-semibold text-slate-500 dark:text-slate-400 tracking-wider border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="p-4 w-10">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900 w-4 h-4 cursor-pointer" />
                        </th>
                        <th class="p-4">Customer</th>
                        <th class="p-4">Contact Details</th>
                        <th class="p-4">Total Orders</th>
                        <th class="p-4">Total Spent</th>
                        <th class="p-4">Loyalty Points & Value</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-slate-100 dark:divide-slate-700/50">
                    <!-- Javascript will populate rows here to allow instant searching and sorting -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- ================= CUSTOMER PROFILE MODAL ================= -->
    <div id="detailModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 max-w-2xl w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                <div>
                    <h2 id="profName" class="text-base font-semibold text-slate-900 dark:text-white"></h2>
                    <p id="profContact" class="text-xs font-medium text-slate-500 mt-1 tabular-nums"></p>
                </div>
                <button onclick="document.getElementById('detailModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <div class="p-5 sm:p-6 overflow-y-auto space-y-6 flex-1 custom-scrollbar">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-emerald-50 dark:bg-emerald-500/10 p-4 rounded-sm border border-emerald-200 dark:border-emerald-500/20">
                        <p class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Lifetime Spend</p>
                        <p id="profSpend" class="text-lg font-semibold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums"></p>
                    </div>
                    <div class="bg-indigo-50 dark:bg-indigo-500/10 p-4 rounded-sm border border-indigo-200 dark:border-indigo-500/20">
                        <p class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Loyalty Balance</p>
                        <p id="profPoints" class="text-lg font-semibold text-indigo-700 dark:text-indigo-300 mt-1 tabular-nums"></p>
                        <p id="profValue" class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400 mt-0.5 tabular-nums"></p>
                    </div>
                    <div class="flex items-center">
                        <button onclick="openLoyaltyModalFromProfile()" class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium p-3 rounded-sm text-xs transition-colors shadow-sm flex items-center justify-center gap-1.5 h-full">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="6" /><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            Manage Points
                        </button>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Order History</h3>
                    <div id="profOrders" class="space-y-2.5">
                        <!-- Populated via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= LOYALTY ADJUSTMENT MODAL ================= -->
    <div id="loyaltyModal" class="hidden fixed inset-0 bg-slate-900/60 z-[60] flex items-center justify-center p-4 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 max-w-sm w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl p-5 sm:p-6 flex flex-col">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white mb-1">Adjust Loyalty Points</h3>
            <p class="text-xs text-slate-500 mb-5">Modifying balance for <span id="loyaltyCustomerName" class="text-slate-900 dark:text-white font-semibold"></span>.</p>

            <form onsubmit="handleAdjustLoyalty(event)" class="space-y-4">
                @csrf
                <input type="hidden" id="loyaltyCustomerId" />
                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Action</label>
                    <select id="loyaltyAction" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-slate-100">
                        <option value="add">Add Points (Bonus / Reward)</option>
                        <option value="subtract">Subtract Points (Penalty / Fix)</option>
                        <option value="set">Set Exact Balance</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Points Value</label>
                    <input type="number" id="loyaltyPoints" required min="1" placeholder="e.g. 100" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-slate-100" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Reason / Note (Optional)</label>
                    <input type="text" id="loyaltyReason" placeholder="e.g. Customer compensation" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-slate-100" />
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('loyaltyModal').classList.add('hidden')" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" id="loyaltySubmitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // State Initialization
    let customers = @json($customers);
    let selectedIds = new Set();
    let currentCustomer = null;
    let toastTimer = null;

    // --- Helpers ---
    function csrfToken() {
        return document.querySelector('input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';
    }

    function apiHeaders(extra) {
        return Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken()
        }, extra || {});
    }

    // Escape user-supplied text before injecting into HTML
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // Toast Notification Utility
    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const msgEl = document.getElementById('toastMessage');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');

        toast.className = `fixed top-6 right-6 z-[70] flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${
            type === 'success'
            ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
            : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'
        }`;

        iconSuccess.classList.toggle('hidden', type !== 'success');
        iconError.classList.toggle('hidden', type !== 'error');
        msgEl.innerText = message;
        toast.classList.remove('hidden');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    // Formatters
    const formatNumber = (num) => new Intl.NumberFormat().format(Number(num) || 0);
    const formatDate = (dateString) => new Date(dateString).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

    // Table Rendering Logic
    function renderTable() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const filter = document.getElementById('filterSelect').value;
        const sortBy = document.getElementById('sortSelect').value;
        const tbody = document.getElementById('tableBody');
        const emptyState = document.getElementById('emptyState');
        const tableContainer = document.getElementById('tableContainer');

        let filtered = customers.filter(c => {
            // Text Search
            const matchesSearch = !search ||
                (c.name && c.name.toLowerCase().includes(search)) ||
                (c.phone && c.phone.toLowerCase().includes(search)) ||
                (c.email && c.email.toLowerCase().includes(search));

            // Filters
            const matchesFilter = filter === 'all' || (filter === 'has_points' && Number(c.loyalty_balance || 0) > 0);

            return matchesSearch && matchesFilter;
        });

        // Sorting
        filtered.sort((a, b) => {
            if (sortBy === 'spend_high') return Number(b.total_spent || 0) - Number(a.total_spent || 0);
            if (sortBy === 'loyalty_high') return Number(b.loyalty_balance || 0) - Number(a.loyalty_balance || 0);
            if (sortBy === 'orders_high') return Number(b.orders_count || 0) - Number(a.orders_count || 0);
            return new Date(b.created_at).getTime() - new Date(a.created_at).getTime(); // newest
        });

        // Bulk Delete Button UI Update
        const btn = document.getElementById('bulkDeleteBtn');
        const txt = document.getElementById('bulkDeleteText');
        if (selectedIds.size > 0) {
            btn.classList.remove('hidden');
            txt.innerText = `Delete Selected (${selectedIds.size})`;
        } else {
            btn.classList.add('hidden');
        }

        document.getElementById('selectAllCheckbox').checked = filtered.length > 0 && Array.from(selectedIds).every(id => filtered.find(f => f.id === id)) && selectedIds.size === filtered.length;

        if (filtered.length === 0) {
            emptyState.classList.remove('hidden');
            tableContainer.classList.add('hidden');
            return;
        }

        emptyState.classList.add('hidden');
        tableContainer.classList.remove('hidden');

        // Build HTML
        let html = '';
        filtered.forEach(c => {
            const points = Number(c.loyalty_balance || 0);
            const worthKsh = points * 0.40;
            const isSelected = selectedIds.has(c.id);

            html += `
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors ${isSelected ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : ''}">
                <td class="p-4">
                    <input type="checkbox" onchange="toggleSelect(${c.id})" ${isSelected ? 'checked' : ''} class="rounded border-slate-300 text-slate-900 focus:ring-slate-900 w-4 h-4 cursor-pointer" />
                </td>
                <td class="p-4">
                    <div class="font-semibold text-slate-900 dark:text-white">${esc(c.name)}</div>
                    <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mt-0.5">Joined ${esc(formatDate(c.created_at))}</div>
                </td>
                <td class="p-4">
                    <div class="font-medium text-slate-800 dark:text-slate-200 tabular-nums">${esc(c.phone || 'No phone')}</div>
                    <div class="text-xs text-slate-500">${esc(c.email || 'No email provided')}</div>
                </td>
                <td class="p-4 font-medium text-slate-700 dark:text-slate-300 tabular-nums">${esc(c.orders_count || 0)} orders</td>
                <td class="p-4 font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">KES ${formatNumber(c.total_spent)}</td>
                <td class="p-4">
                    <div class="flex flex-col">
                        <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-400 dark:border-indigo-500/20 px-2.5 py-1 rounded-sm text-xs font-semibold tabular-nums w-fit">
                            ${formatNumber(points)} pts
                        </span>
                        <span class="text-[11px] font-medium text-slate-500 mt-1 tabular-nums">
                            Worth KES ${worthKsh.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </span>
                    </div>
                </td>
                <td class="p-4 flex items-center justify-end gap-2">
                    <button onclick="handleQuickLoyalty(${c.id})" class="bg-amber-50 hover:bg-amber-100 border border-amber-200 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-400 text-amber-700 px-3 py-1.5 rounded-sm text-xs font-semibold transition-colors flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="6" /><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Points
                    </button>
                    <button onclick="handleViewCustomer(${c.id})" class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white px-3 py-1.5 rounded-sm text-xs font-medium transition-colors shadow-sm">
                        View Profile
                    </button>
                </td>
            </tr>`;
        });

        tbody.innerHTML = html;
    }

    // Event Listeners for Filters
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('filterSelect').addEventListener('change', renderTable);
    document.getElementById('sortSelect').addEventListener('change', renderTable);

    // Bulk Selection Logic
    window.toggleSelect = function(id) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
        renderTable();
    };

    window.toggleSelectAll = function(el) {
        if (el.checked) {
            // Get currently visible filtered IDs
            const search = document.getElementById('searchInput').value.toLowerCase();
            const filter = document.getElementById('filterSelect').value;
            customers.forEach(c => {
                const matchesSearch = !search || (c.name && c.name.toLowerCase().includes(search)) || (c.phone && c.phone.toLowerCase().includes(search)) || (c.email && c.email.toLowerCase().includes(search));
                const matchesFilter = filter === 'all' || (filter === 'has_points' && Number(c.loyalty_balance || 0) > 0);
                if (matchesSearch && matchesFilter) selectedIds.add(c.id);
            });
        } else {
            selectedIds.clear();
        }
        renderTable();
    };

    // Bulk Delete
    window.handleBulkDelete = async function() {
        if (selectedIds.size === 0) return;
        if (!confirm(`Are you sure you want to delete ${selectedIds.size} selected customer(s)?`)) return;

        const btn = document.getElementById('bulkDeleteBtn');
        btn.disabled = true;
        btn.querySelector('span').innerText = 'Deleting...';

        try {
            const res = await fetch('/api/admin/customers/bulk-delete', {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ ids: Array.from(selectedIds) })
            });

            if (res.ok) {
                showToast('success', `${selectedIds.size} customer(s) deleted successfully.`);
                customers = customers.filter(c => !selectedIds.has(c.id));
                selectedIds.clear();
                renderTable();
            } else {
                throw new Error();
            }
        } catch (err) {
            showToast('error', 'Failed to delete selected customers.');
        } finally {
            btn.disabled = false;
            renderTable();
        }
    };

    // Export CSV Client-Side
    window.handleExportContacts = function() {
        if (customers.length === 0) return showToast('error', 'No customers to export.');

        const csvCell = (v) => `"${String(v === null || v === undefined ? '' : v).replace(/"/g, '""')}"`;
        const headers = ['Name', 'Phone', 'Email', 'Loyalty Balance', 'Joined Date'];
        const csvRows = [headers.join(',')];

        customers.forEach(c => {
            const row = [
                csvCell(c.name),
                csvCell(c.phone),
                csvCell(c.email),
                c.loyalty_balance || 0,
                csvCell(formatDate(c.created_at))
            ];
            csvRows.push(row.join(','));
        });

        const blob = new Blob([csvRows.join('\n')], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `freshmark_customers_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        showToast('success', 'Contacts exported successfully.');
    };

    // Profile View Logic
    window.handleViewCustomer = async function(id) {
        try {
            // Fetch detailed customer profile (with orders)
            const res = await fetch(`/api/admin/customers/${id}`, {
                headers: apiHeaders(),
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            currentCustomer = data;

            // Populate UI
            document.getElementById('profName').innerText = data.name;
            document.getElementById('profContact').innerText = `${data.phone || ''} | ${data.email || 'No Email'}`;
            document.getElementById('profSpend').innerText = `KES ${formatNumber(data.total_spent || 0)}`;
            document.getElementById('profPoints').innerText = `${formatNumber(data.loyalty_balance || 0)} pts`;
            document.getElementById('profValue').innerText = `Worth KES ${(Number(data.loyalty_balance || 0) * 0.4).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

            // Populate Orders
            const ordersContainer = document.getElementById('profOrders');
            if (!data.orders || data.orders.length === 0) {
                ordersContainer.innerHTML = `<p class="text-xs text-slate-500 font-medium bg-slate-50 dark:bg-slate-900/40 p-6 rounded-sm text-center border border-dashed border-slate-200 dark:border-slate-700">No orders recorded yet.</p>`;
            } else {
                ordersContainer.innerHTML = data.orders.map(order => `
                    <div class="bg-slate-50 dark:bg-slate-900/40 p-3.5 rounded-sm border border-slate-200 dark:border-slate-700 flex justify-between items-center text-xs">
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white text-sm">${esc(order.order_number)}</p>
                            <p class="text-slate-500 font-medium mt-0.5">${esc(new Date(order.created_at).toLocaleString())} <span class="uppercase text-indigo-600 dark:text-indigo-400 font-semibold">${esc(String(order.status || '').replace(/_/g, ' '))}</span></p>
                        </div>
                        <div class="text-right flex flex-col items-end gap-1">
                            <p class="font-semibold text-slate-900 dark:text-white text-sm tabular-nums">KES ${formatNumber(order.total_amount)}</p>
                            <span class="px-2 py-0.5 rounded-sm text-[10px] uppercase font-semibold border ${order.payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400'}">
                                ${esc(order.payment_status)}
                            </span>
                        </div>
                    </div>
                `).join('');
            }

            document.getElementById('detailModal').classList.remove('hidden');
        } catch (err) {
            showToast('error', 'Failed to load customer profile.');
        }
    };

    // Loyalty Adjustment Logic
    window.handleQuickLoyalty = function(id) {
        const c = customers.find(x => x.id === id);
        if (!c) return;
        currentCustomer = c;
        openLoyaltyModal();
    };

    window.openLoyaltyModalFromProfile = function() {
        document.getElementById('detailModal').classList.add('hidden');
        openLoyaltyModal();
    };

    function openLoyaltyModal() {
        document.getElementById('loyaltyCustomerName').innerText = currentCustomer.name;
        document.getElementById('loyaltyCustomerId').value = currentCustomer.id;
        document.getElementById('loyaltyAction').value = 'add';
        document.getElementById('loyaltyPoints').value = '';
        document.getElementById('loyaltyReason').value = '';
        document.getElementById('loyaltyModal').classList.remove('hidden');
    }

    window.handleAdjustLoyalty = async function(e) {
        e.preventDefault();
        const btn = document.getElementById('loyaltySubmitBtn');
        btn.disabled = true;
        btn.innerText = 'Saving...';

        const id = document.getElementById('loyaltyCustomerId').value;
        const payload = {
            action: document.getElementById('loyaltyAction').value,
            points: Number(document.getElementById('loyaltyPoints').value),
            reason: document.getElementById('loyaltyReason').value
        };

        try {
            const res = await fetch(`/api/admin/customers/${id}/loyalty`, {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });

            if (!res.ok) throw new Error();
            const data = await res.json();

            // Update local array state
            const cIndex = customers.findIndex(c => c.id === Number(id));
            if (cIndex > -1) {
                customers[cIndex].loyalty_balance = data.new_balance;
            }

            showToast('success', 'Loyalty balance updated successfully.');
            document.getElementById('loyaltyModal').classList.add('hidden');
            renderTable();
        } catch (err) {
            showToast('error', 'Failed to update loyalty balance.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Confirm';
        }
    };

    // Initial render
    renderTable();
</script>

</x-layouts.admin>