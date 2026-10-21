<x-layouts.admin title="Customer CRM & Loyalty | Admin">

@php
    $isSuperAdmin = (auth()->user()->role ?? '') === 'super_admin';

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

    $fieldClass = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-slate-100';
    $labelClass = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-[80] max-w-md flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4">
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
        <div class="flex flex-wrap items-center gap-3">
            <button id="bulkDeleteBtn" onclick="handleBulkDelete()" class="hidden bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap disabled:opacity-50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2M10 11v6M14 11v6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <span id="bulkDeleteText">Delete Selected (0)</span>
            </button>
            <button onclick="openReportModal()" class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><line x1="18" y1="20" x2="18" y2="10" stroke-linecap="round" /><line x1="12" y1="20" x2="12" y2="4" stroke-linecap="round" /><line x1="6" y1="20" x2="6" y2="14" stroke-linecap="round" /></svg>
                Customer Reports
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
                    <div class="flex flex-col gap-2 justify-center">
                        <button onclick="openLoyaltyModalFromProfile()" class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium p-3 rounded-sm text-xs transition-colors shadow-sm flex items-center justify-center gap-1.5">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="6" /><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            Manage Points
                        </button>
                        @if ($isSuperAdmin)
                            <button onclick="openEditFromProfile()" class="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 font-medium p-3 rounded-sm text-xs transition-colors shadow-sm flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke-linecap="round" stroke-linejoin="round" /><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                Edit Customer
                            </button>
                        @endif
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
                    <label class="{{ $labelClass }}">Action</label>
                    <select id="loyaltyAction" class="{{ $fieldClass }}">
                        <option value="add">Add Points (Bonus / Reward)</option>
                        <option value="subtract">Subtract Points (Penalty / Fix)</option>
                        <option value="set">Set Exact Balance</option>
                    </select>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Points Value</label>
                    <input type="number" id="loyaltyPoints" required min="1" placeholder="e.g. 100" class="{{ $fieldClass }}" />
                </div>

                <div>
                    <label class="{{ $labelClass }}">Reason / Note (Optional)</label>
                    <input type="text" id="loyaltyReason" placeholder="e.g. Customer compensation" class="{{ $fieldClass }}" />
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('loyaltyModal').classList.add('hidden')" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" id="loyaltySubmitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= EDIT CUSTOMER MODAL (super admin) ================= -->
    @if ($isSuperAdmin)
    <div id="editModal" class="hidden fixed inset-0 bg-slate-900/60 z-[60] flex items-center justify-center p-4 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 max-w-md w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl p-5 sm:p-6 flex flex-col">
            <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-200 dark:border-slate-700">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Edit Customer</h3>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1" aria-label="Close">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <form onsubmit="handleEditCustomer(event)" class="space-y-4">
                <input type="hidden" id="editCustomerId" />
                <div>
                    <label class="{{ $labelClass }}">Full Name</label>
                    <input type="text" id="editName" required maxlength="255" class="{{ $fieldClass }}" />
                </div>
                <div>
                    <label class="{{ $labelClass }}">Phone Number</label>
                    <input type="text" id="editPhone" required maxlength="30" class="{{ $fieldClass }}" />
                </div>
                <div>
                    <label class="{{ $labelClass }}">Email</label>
                    <input type="email" id="editEmail" maxlength="255" placeholder="No email on file" class="{{ $fieldClass }}" />
                </div>
                <div>
                    <label class="{{ $labelClass }}">Password</label>
                    <input type="text" id="editPassword" disabled readonly class="w-full border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900/60 rounded-sm p-2.5 text-sm font-medium text-slate-500 dark:text-slate-400 cursor-not-allowed tracking-widest" />
                    <p class="text-[11px] text-slate-500 mt-1.5 leading-snug">Passwords are stored encrypted (hashed), so the original can't be displayed, and it can't be changed from here.</p>
                </div>

                <div class="flex gap-3 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Cancel</button>
                    <button type="submit" id="editSubmitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- ================= CUSTOMER REPORTS MODAL ================= -->
    <div id="reportModal" class="hidden fixed inset-0 bg-slate-900/60 z-[60] flex items-center justify-center p-4 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 max-w-5xl w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Customer Reports</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pick a report, generate it, then export to CSV or print.</p>
                </div>
                <button type="button" onclick="closeReportModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1" aria-label="Close">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <div class="p-5 border-b border-slate-200 dark:border-slate-700">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="md:col-span-5">
                        <label class="{{ $labelClass }}">Report</label>
                        <select id="reportType" onchange="updateReportControls()" class="{{ $fieldClass }}">
                            <option value="directory">Customer Directory (everyone)</option>
                            <option value="top_spenders">Top Spenders (paid orders)</option>
                            <option value="frequent">Most Frequent Customers</option>
                            <option value="new_customers">New Customers (joined in period)</option>
                            <option value="inactive">Inactive / Lapsed Customers</option>
                            <option value="loyalty">Loyalty Points Balances</option>
                            <option value="outstanding">Outstanding Balances (unpaid orders)</option>
                        </select>
                    </div>

                    <div id="reportRangeWrap" class="hidden md:col-span-3">
                        <label class="{{ $labelClass }}">Period</label>
                        <select id="reportFilter" onchange="updateReportControls()" class="{{ $fieldClass }}">
                            <option value="today">Today</option>
                            <option value="this_week">This Week</option>
                            <option value="this_month" selected>This Month</option>
                            <option value="this_year">This Year</option>
                            <option value="all_time">All Time</option>
                            <option value="custom">Custom Range...</option>
                        </select>
                    </div>

                    <div id="reportDaysWrap" class="hidden md:col-span-3">
                        <label class="{{ $labelClass }}">No order in last (days)</label>
                        <input type="number" id="reportDays" min="1" max="3650" value="60" class="{{ $fieldClass }}" />
                    </div>

                    <div class="md:col-span-4">
                        <button type="button" id="reportGenerateBtn" onclick="generateReport()" class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50">Generate Report</button>
                    </div>
                </div>

                <div id="reportCustomWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 max-w-md">
                    <div>
                        <label class="{{ $labelClass }}">Start Date</label>
                        <input type="date" id="reportStart" class="{{ $fieldClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">End Date</label>
                        <input type="date" id="reportEnd" class="{{ $fieldClass }}" />
                    </div>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-5 custom-scrollbar min-h-[220px]">
                <div id="reportPlaceholder" class="text-center text-sm text-slate-500 py-12">Choose a report above and press <strong>Generate Report</strong>.</div>
                <div id="reportLoading" class="hidden flex-col items-center justify-center py-12 gap-3 text-slate-500">
                    <div class="w-6 h-6 border-2 border-slate-300 border-t-slate-700 rounded-full animate-spin"></div>
                    <span class="text-sm font-medium">Building report...</span>
                </div>
                <div id="reportResult" class="hidden">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                        <h3 id="reportTitle" class="text-sm font-semibold text-slate-900 dark:text-white"></h3>
                        <p id="reportMeta" class="text-xs text-slate-500"></p>
                    </div>
                    <div id="reportSummary" class="flex flex-wrap gap-3 mb-4"></div>
                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-700 rounded-sm">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead id="reportHead" class="bg-slate-50 dark:bg-slate-900/40 text-[10px] uppercase font-semibold text-slate-500 dark:text-slate-400 tracking-wider border-b border-slate-200 dark:border-slate-700"></thead>
                            <tbody id="reportBody" class="divide-y divide-slate-100 dark:divide-slate-700/50 text-slate-700 dark:text-slate-300"></tbody>
                        </table>
                    </div>
                    <p id="reportEmpty" class="hidden text-center text-sm text-slate-500 py-8">No records found for this report.</p>
                </div>
            </div>

            <div class="p-4 border-t border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 flex flex-wrap justify-end gap-3">
                <button type="button" id="reportCsvBtn" onclick="exportReportCsv()" disabled class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">Export CSV</button>
                <button type="button" id="reportPrintBtn" onclick="printReport()" disabled class="bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2 px-4 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">Print / Save PDF</button>
                <button type="button" onclick="closeReportModal()" class="bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2 px-4 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    // State Initialization
    const IS_SUPER = @json($isSuperAdmin);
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

    // Reads a JSON error body from a failed response and returns a readable message
    async function responseError(res, fallback) {
        let data = {};
        try { data = await res.json(); } catch (_) { /* non-JSON */ }
        if (data.errors) return Object.values(data.errors).flat().join('\n');
        return data.message || `${fallback} (server error ${res.status})`;
    }

    // Toast Notification Utility
    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const msgEl = document.getElementById('toastMessage');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');

        toast.className = `fixed top-6 right-6 z-[80] max-w-md flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${
            type === 'success'
            ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
            : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'
        }`;

        iconSuccess.classList.toggle('hidden', type !== 'success');
        iconError.classList.toggle('hidden', type !== 'error');
        msgEl.innerText = message;
        toast.classList.remove('hidden');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 6000);
    }

    // Formatters
    const formatNumber = (num) => new Intl.NumberFormat().format(Number(num) || 0);
    const formatDate = (dateString) => new Date(dateString).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    const csvCell = (v) => `"${String(v === null || v === undefined ? '' : v).replace(/"/g, '""')}"`;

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
                <td class="p-4">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <button onclick="handleQuickLoyalty(${c.id})" class="bg-amber-50 hover:bg-amber-100 border border-amber-200 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-400 text-amber-700 px-3 py-1.5 rounded-sm text-xs font-semibold transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="6" /><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            Points
                        </button>
                        ${IS_SUPER ? `
                        <button onclick="openEditCustomer(${c.id})" class="bg-white hover:bg-slate-50 border border-slate-200 dark:bg-slate-800 dark:border-slate-600 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 px-3 py-1.5 rounded-sm text-xs font-semibold transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke-linecap="round" stroke-linejoin="round" /><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            Edit
                        </button>` : ''}
                        <button onclick="handleViewCustomer(${c.id})" class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white px-3 py-1.5 rounded-sm text-xs font-medium transition-colors shadow-sm">
                            View Profile
                        </button>
                        <button onclick="handleDeleteCustomer(${c.id})" title="Delete customer" class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10 p-1.5 rounded-sm transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                    </div>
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

    // --- Delete (single + bulk share one endpoint) ---
    async function deleteCustomers(ids, confirmText) {
        if (!ids.length) return;
        if (!confirm(confirmText)) return;

        const bulkBtn = document.getElementById('bulkDeleteBtn');
        bulkBtn.disabled = true;

        try {
            const res = await fetch('/api/admin/customers/bulk-delete', {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ ids })
            });

            if (!res.ok) throw new Error(await responseError(res, 'Failed to delete'));

            const data = await res.json();
            const removed = new Set(data.deleted_ids || []);
            customers = customers.filter(c => !removed.has(c.id));
            removed.forEach(id => selectedIds.delete(id));
            // Anything skipped stays in the list but is no longer selected
            (data.skipped || []).forEach(s => selectedIds.delete(s.id));

            showToast((data.skipped || []).length ? 'error' : 'success', data.message || 'Customer(s) deleted.');
            renderTable();
        } catch (err) {
            showToast('error', err.message || 'Failed to delete customer(s).');
        } finally {
            bulkBtn.disabled = false;
        }
    }

    window.handleBulkDelete = function() {
        deleteCustomers(Array.from(selectedIds), `Are you sure you want to delete ${selectedIds.size} selected customer(s)?`);
    };

    window.handleDeleteCustomer = function(id) {
        const c = customers.find(x => x.id === id);
        if (!c) return;
        deleteCustomers([id], `Delete ${c.name}? This cannot be undone.`);
    };

    // Export CSV Client-Side
    window.handleExportContacts = function() {
        if (customers.length === 0) return showToast('error', 'No customers to export.');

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

        downloadCsv(csvRows.join('\n'), `freshmark_customers_${new Date().toISOString().split('T')[0]}.csv`);
        showToast('success', 'Contacts exported successfully.');
    };

    function downloadCsv(content, filename) {
        const blob = new Blob(['\uFEFF' + content], { type: 'text/csv;charset=utf-8;' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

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

    // --- Edit customer (super admin) ---
    window.openEditCustomer = async function(id) {
        if (!IS_SUPER) return;
        try {
            const res = await fetch(`/api/admin/customers/${id}`, { headers: apiHeaders(), credentials: 'same-origin' });
            if (!res.ok) throw new Error(await responseError(res, 'Failed to load customer'));
            const data = await res.json();

            document.getElementById('editCustomerId').value = data.id;
            document.getElementById('editName').value = data.name || '';
            document.getElementById('editPhone').value = data.phone || '';
            document.getElementById('editEmail').value = data.email || '';
            document.getElementById('editPassword').value = data.has_password ? '••••••••••' : 'No password set';
            document.getElementById('editModal').classList.remove('hidden');
        } catch (err) {
            showToast('error', err.message || 'Failed to load customer.');
        }
    };

    window.openEditFromProfile = function() {
        if (!currentCustomer) return;
        const id = currentCustomer.id;
        document.getElementById('detailModal').classList.add('hidden');
        openEditCustomer(id);
    };

    window.closeEditModal = function() {
        document.getElementById('editModal')?.classList.add('hidden');
    };

    window.handleEditCustomer = async function(e) {
        e.preventDefault();
        const btn = document.getElementById('editSubmitBtn');
        btn.disabled = true;
        btn.innerText = 'Saving...';

        const id = Number(document.getElementById('editCustomerId').value);
        // Only name / phone / email are sent. The password can't be edited from here.
        const payload = {
            name: document.getElementById('editName').value.trim(),
            phone: document.getElementById('editPhone').value.trim(),
            email: document.getElementById('editEmail').value.trim() || null
        };

        try {
            const res = await fetch(`/api/admin/customers/${id}`, {
                method: 'PUT',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            if (!res.ok) throw new Error(await responseError(res, 'Failed to update customer'));

            const idx = customers.findIndex(c => c.id === id);
            if (idx > -1) Object.assign(customers[idx], payload);

            showToast('success', 'Customer updated successfully.');
            closeEditModal();
            renderTable();
        } catch (err) {
            showToast('error', err.message || 'Failed to update customer.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Save Changes';
        }
    };

    // --- Customer reports ---
    const RANGE_TYPES = ['top_spenders', 'frequent', 'new_customers', 'outstanding'];
    let reportData = null;

    window.openReportModal = function() {
        updateReportControls();
        document.getElementById('reportModal').classList.remove('hidden');
    };

    window.closeReportModal = function() {
        document.getElementById('reportModal').classList.add('hidden');
    };

    window.updateReportControls = function() {
        const type = document.getElementById('reportType').value;
        const usesRange = RANGE_TYPES.includes(type);
        const isCustom = document.getElementById('reportFilter').value === 'custom';

        document.getElementById('reportRangeWrap').classList.toggle('hidden', !usesRange);
        document.getElementById('reportDaysWrap').classList.toggle('hidden', type !== 'inactive');
        document.getElementById('reportCustomWrap').classList.toggle('hidden', !(usesRange && isCustom));
    };

    function setReportState(state) {
        document.getElementById('reportPlaceholder').classList.toggle('hidden', state !== 'placeholder');
        const loading = document.getElementById('reportLoading');
        loading.classList.toggle('hidden', state !== 'loading');
        loading.classList.toggle('flex', state === 'loading');
        document.getElementById('reportResult').classList.toggle('hidden', state !== 'result');
    }

    const reportCell = (v) => typeof v === 'number'
        ? v.toLocaleString(undefined, { maximumFractionDigits: 2 })
        : String(v === null || v === undefined ? '' : v);

    window.generateReport = async function() {
        const type = document.getElementById('reportType').value;
        const filter = document.getElementById('reportFilter').value;
        const params = new URLSearchParams({ type });

        if (RANGE_TYPES.includes(type)) {
            params.set('filter', filter);
            if (filter === 'custom') {
                const start = document.getElementById('reportStart').value;
                const end = document.getElementById('reportEnd').value;
                if (!start || !end) return showToast('error', 'Please choose both a start and an end date.');
                if (start > end) return showToast('error', 'Start date cannot be after the end date.');
                params.set('start_date', start);
                params.set('end_date', end);
            }
        }
        if (type === 'inactive') params.set('days', document.getElementById('reportDays').value || '60');

        const btn = document.getElementById('reportGenerateBtn');
        btn.disabled = true;
        setReportState('loading');
        reportData = null;
        document.getElementById('reportCsvBtn').disabled = true;
        document.getElementById('reportPrintBtn').disabled = true;

        try {
            const res = await fetch(`/api/admin/customer-reports?${params.toString()}`, {
                headers: apiHeaders(),
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error(await responseError(res, 'Failed to generate report'));
            reportData = await res.json();
            renderReport(reportData);
        } catch (err) {
            setReportState('placeholder');
            showToast('error', err.message || 'Failed to generate report.');
        } finally {
            btn.disabled = false;
        }
    };

    function renderReport(data) {
        document.getElementById('reportTitle').innerText = data.title;
        document.getElementById('reportMeta').innerText = `${data.range} · Generated ${data.generated_at}`;

        document.getElementById('reportSummary').innerHTML = Object.entries(data.summary || {}).map(([label, val]) => `
            <div class="bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-sm px-4 py-2.5">
                <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">${esc(label)}</p>
                <p class="text-base font-semibold text-slate-900 dark:text-white tabular-nums">${esc(reportCell(val))}</p>
            </div>`).join('');

        document.getElementById('reportHead').innerHTML =
            '<tr>' + data.headers.map(h => `<th class="p-3 whitespace-nowrap">${esc(h)}</th>`).join('') + '</tr>';

        const rows = data.rows || [];
        document.getElementById('reportBody').innerHTML = rows.map(row =>
            '<tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">' +
            row.map(cell => `<td class="p-3 whitespace-nowrap tabular-nums">${esc(reportCell(cell))}</td>`).join('') +
            '</tr>').join('');

        document.getElementById('reportEmpty').classList.toggle('hidden', rows.length > 0);
        document.getElementById('reportCsvBtn').disabled = rows.length === 0;
        document.getElementById('reportPrintBtn').disabled = rows.length === 0;
        setReportState('result');
    }

    window.exportReportCsv = function() {
        if (!reportData || !(reportData.rows || []).length) return;
        const lines = [
            reportData.headers.map(csvCell).join(','),
            ...reportData.rows.map(r => r.map(csvCell).join(','))
        ];
        const slug = reportData.title.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        downloadCsv(lines.join('\n'), `freshmark_${slug}_${new Date().toISOString().split('T')[0]}.csv`);
        showToast('success', 'Report exported.');
    };

    window.printReport = function() {
        if (!reportData) return;
        const w = window.open('', '_blank');
        if (!w) return showToast('error', 'Your browser blocked the print window. Please allow pop-ups for this site.');

        const head = reportData.headers.map(h => `<th>${esc(h)}</th>`).join('');
        const body = reportData.rows.map(r => '<tr>' + r.map(c => `<td>${esc(reportCell(c))}</td>`).join('') + '</tr>').join('');
        const summary = Object.entries(reportData.summary || {}).map(([k, v]) => `<div><span>${esc(k)}</span><strong>${esc(reportCell(v))}</strong></div>`).join('');

        w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>${esc(reportData.title)}</title>
        <style>
            @page { size: A4 landscape; margin: 12mm; }
            body { font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 12px; }
            h1 { font-size: 18px; margin: 0 0 2px; letter-spacing: 1px; }
            h2 { font-size: 14px; margin: 0 0 4px; font-weight: 600; }
            .meta { color: #555; margin-bottom: 12px; }
            .summary { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
            .summary div { border: 1px solid #bbb; padding: 6px 12px; }
            .summary span { display: block; font-size: 10px; text-transform: uppercase; color: #555; }
            .summary strong { font-size: 14px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
            th { background: #f1f1f1; font-size: 10px; text-transform: uppercase; }
            tr:nth-child(even) td { background: #fafafa; }
        </style></head><body>
        <h1>FRESH MARK</h1>
        <h2>${esc(reportData.title)}</h2>
        <div class="meta">${esc(reportData.range)} &middot; Generated ${esc(reportData.generated_at)}</div>
        <div class="summary">${summary}</div>
        <table><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table>
        </body></html>`);
        w.document.close();
        w.focus();
        setTimeout(() => w.print(), 300);
    };

    // Initial render
    renderTable();
</script>

</x-layouts.admin>