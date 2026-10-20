<x-layouts.admin title="Operations & Finance | Admin">

@php
    // Fetch initial datasets server-side with fallback handling
    $safeGet = function (callable $cb) {
        try { return $cb(); } catch (\Throwable $e) { \Log::error('Operations load failed: ' . $e->getMessage()); return null; }
    };

    $expenses = $safeGet(fn () => \Illuminate\Support\Facades\DB::table('expenses')->orderBy('expense_date', 'desc')->get()) ?? collect([]);

    $stockItems = $safeGet(fn () => \Illuminate\Support\Facades\DB::table('stock_items')->orderBy('created_at', 'desc')->get())
        ?? $safeGet(fn () => \Illuminate\Support\Facades\DB::table('stocks')->orderBy('created_at', 'desc')->get())
        ?? collect([]);

    $purchases = $safeGet(fn () => \Illuminate\Support\Facades\DB::table('purchases')->orderBy('purchase_date', 'desc')->get()) ?? collect([]);

    $usageLogs = $safeGet(fn () => \Illuminate\Support\Facades\DB::table('stock_usages')
        ->leftJoin('stock_items', 'stock_usages.stock_item_id', '=', 'stock_items.id')
        ->select('stock_usages.*', 'stock_items.name as stock_item_name', 'stock_items.unit as stock_item_unit')
        ->orderBy('usage_date', 'desc')
        ->get()) ?? collect([]);

    $field = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-800 dark:text-slate-100';
    $label = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
    $submit = 'w-full bg-slate-900 dark:bg-indigo-600 text-white font-medium text-sm py-2.5 rounded-sm hover:bg-slate-800 dark:hover:bg-indigo-500 transition-colors flex items-center justify-center gap-2 disabled:opacity-70';

    $expenseCategories = [
        'water bill', 'electricity bill', 'rent', 'repairs & equipment maintenance', 'expertise consultation',
        'meals', 'transport', 'airtime', 'stationery', 'marketing', 'equipment replacement', 'internet',
        'licences and permits', 'premises maintenance and service', 'packaging', 'accounting', 'labour', 'Other',
    ];
    $stockCategories = ['Detergent', 'Softener', 'Rust remover', 'Stain remover', 'Hydrogen peroxide', 'Packaging', 'Other'];
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 print:hidden">
        <div id="toastIconSuccess" class="hidden text-emerald-600 dark:text-emerald-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" /><path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <div id="toastIconError" class="hidden text-red-600 dark:text-red-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200 whitespace-pre-line"></p>
    </div>

    <!-- Print Header (Only visible when printing reports) -->
    <div class="hidden print:block mb-6 border-b border-black pb-4">
        <h1 class="text-xl font-bold uppercase tracking-wider">FRESHMARK DRY CLEANERS</h1>
        <h2 id="printReportTitle" class="text-sm font-medium mt-1">Operations &amp; Finance Report: EXPENSES</h2>
        <p class="text-xs text-slate-500 mt-1">Generated on: <span id="printDate">{{ now()->toDayDateTimeString() }}</span></p>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700 print:hidden">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 12h-4l-3 9L9 3l-3 9H2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Operations &amp; Finance
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Manage expenses, stock inventory, purchasing, and usage logs.</p>
        </div>
        <button
            type="button"
            onclick="window.print()"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium text-sm py-2 px-4 rounded-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" stroke-linecap="round" stroke-linejoin="round" /><rect x="6" y="14" width="12" height="8" rx="1" /></svg>
            Generate Report
        </button>
    </div>

    <!-- GLOBAL LOW STOCK WARNING BANNER -->
    <div id="lowStockBanner" class="hidden bg-white border border-amber-200 text-amber-800 p-4 rounded-md shadow-sm items-start gap-3 print:hidden dark:bg-slate-800 dark:border-amber-500/30 dark:text-amber-400">
        <svg class="w-5 h-5 flex-shrink-0 text-amber-600 dark:text-amber-500 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke-linecap="round" stroke-linejoin="round" /><path d="M12 9v4M12 17h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <div>
            <h3 class="font-semibold text-sm">Low Stock Alert</h3>
            <p class="text-xs mt-1 text-slate-600 dark:text-slate-400">
                The following items are running critically low:
                <span id="lowStockListText" class="font-medium text-amber-700 dark:text-amber-300"></span>.
                Please restock via the Purchases tab.
            </p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md flex overflow-x-auto print:hidden p-1">
        <button type="button" onclick="switchTab('expenses')" id="tabBtnExpenses" class="tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center">Expenses</button>
        <button type="button" onclick="switchTab('stock')" id="tabBtnStock" class="tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center">Stock</button>
        <button type="button" onclick="switchTab('usage')" id="tabBtnUsage" class="tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center">Stock Usage</button>
        <button type="button" onclick="switchTab('purchases')" id="tabBtnPurchases" class="tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center">Purchases</button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- FORM SECTION (LEFT COLUMN) -->
        <div class="lg:col-span-1 bg-white dark:bg-slate-800 p-5 rounded-md border border-slate-200 dark:border-slate-700 h-fit print:hidden">
            <h2 id="formTitle" class="text-base font-semibold text-slate-900 dark:text-white mb-5 pb-3 border-b border-slate-100 dark:border-slate-700/60 capitalize">Record New Expenses</h2>

            <!-- Expense Form -->
            <form id="expenseForm" onsubmit="handleExpenseSubmit(event)" class="space-y-4">
                <div>
                    <label class="{{ $label }}">Category</label>
                    <select id="expCategory" onchange="toggleCustomCategory(this.value)" class="{{ $field }}">
                        @foreach ($expenseCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="customCategoryContainer" class="hidden animate-in fade-in zoom-in duration-200">
                    <label class="{{ $label }}">Specify Category Name</label>
                    <input type="text" id="expCustomCategory" placeholder="e.g. Software Subscription" class="{{ $field }}" />
                </div>

                <div>
                    <label class="{{ $label }}">Amount (KES)</label>
                    <input type="number" step="0.01" min="0" required id="expAmount" placeholder="0.00" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Date</label>
                    <input type="date" required id="expDate" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Description (Optional)</label>
                    <textarea id="expDescription" rows="3" placeholder="Details..." class="{{ $field }}"></textarea>
                </div>
                <button type="submit" id="expSubmitBtn" class="{{ $submit }}">Save Expense</button>
            </form>

            <!-- Stock Form -->
            <form id="stockForm" onsubmit="handleStockSubmit(event)" class="hidden space-y-4">
                <div>
                    <label class="{{ $label }}">Item Name</label>
                    <input type="text" required id="stkName" placeholder="e.g. Omo Powder" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Category</label>
                    <select id="stkCategory" class="{{ $field }}">
                        @foreach ($stockCategories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Initial Qty</label>
                        <input type="number" step="0.01" min="0" required id="stkQty" placeholder="0" class="{{ $field }}" />
                    </div>
                    <div>
                        <label class="{{ $label }}">Unit</label>
                        <select id="stkUnit" class="{{ $field }}">
                            <option value="Ltrs">Litres (Ltrs)</option>
                            <option value="Kgs">Kilograms (Kgs)</option>
                            <option value="Pcs">Pieces (Pcs)</option>
                            <option value="Bags">Bags</option>
                        </select>
                    </div>
                </div>
                <button type="submit" id="stkSubmitBtn" class="{{ $submit }}">Add Inventory Item</button>
            </form>

            <!-- Usage Form -->
            <form id="usageForm" onsubmit="handleUsageSubmit(event)" class="hidden space-y-4">
                <div>
                    <label class="{{ $label }}">Item Used</label>
                    <select required id="usgStockItemId" class="{{ $field }}">
                        <!-- Populated by JS -->
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Quantity Used</label>
                    <input type="number" step="0.01" min="0.01" required id="usgQty" placeholder="e.g. 2.5" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Date Used</label>
                    <input type="date" required id="usgDate" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Notes (Optional)</label>
                    <textarea id="usgNotes" rows="2" placeholder="e.g. End of day wash shift" class="{{ $field }}"></textarea>
                </div>
                <button type="submit" id="usgSubmitBtn" class="{{ $submit }}">Record Usage</button>
            </form>

            <!-- Purchase Form -->
            <form id="purchaseForm" onsubmit="handlePurchaseSubmit(event)" class="hidden space-y-4">
                <div class="bg-slate-50 dark:bg-slate-900/40 p-3 rounded-sm border border-slate-200 dark:border-slate-700">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Restock Existing Item?</label>
                    <select id="purStockItemId" onchange="togglePurchaseItemName(this.value)" class="{{ $field }}">
                        <!-- Populated by JS -->
                    </select>
                    <p class="text-[10px] text-slate-500 mt-2">Selecting an item above automatically adds the quantity to your stock.</p>
                </div>

                <div id="purItemNameContainer">
                    <label class="{{ $label }}">Item Name</label>
                    <input type="text" id="purItemName" placeholder="What did you buy?" class="{{ $field }}" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Qty Bought</label>
                        <input type="number" step="0.01" min="0.01" required id="purQty" placeholder="0" class="{{ $field }}" />
                    </div>
                    <div>
                        <label class="{{ $label }}">Total Cost</label>
                        <input type="number" step="0.01" min="0" required id="purTotalCost" placeholder="0.00" class="{{ $field }}" />
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}">Supplier (Optional)</label>
                    <input type="text" id="purSupplier" placeholder="e.g. Naivas Supermarket" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }}">Date</label>
                    <input type="date" required id="purDate" class="{{ $field }}" />
                </div>
                <button type="submit" id="purSubmitBtn" class="{{ $submit }}">Record Purchase</button>
            </form>
        </div>

        <!-- DATA TABLES (RIGHT COLUMN) -->
        <div class="lg:col-span-2 print:col-span-3 bg-white dark:bg-slate-800 rounded-md print:rounded-none border border-slate-200 dark:border-slate-700 print:border-none overflow-hidden flex flex-col">
            <div class="overflow-x-auto custom-scrollbar flex-1">
                <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300 print:text-black">
                    <thead id="tableHead" class="bg-slate-50 dark:bg-slate-900/40 print:bg-white text-[10px] uppercase font-semibold text-slate-500 dark:text-slate-400 tracking-wider print:text-black border-b border-slate-200 dark:border-slate-700 print:border-black">
                        <!-- Populated by JS depending on active tab -->
                    </thead>
                    <tbody id="tableBody" class="divide-y divide-slate-100 dark:divide-slate-700/50 print:divide-slate-300">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    // Initial Datasets from Blade
    let expenses = @json($expenses);
    let stockItems = @json($stockItems);
    let purchases = @json($purchases);
    let usageLogs = @json($usageLogs);

    let activeTab = 'expenses';
    let toastTimer = null;

    // --- Helpers ---
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    function apiHeaders(extra) {
        return Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }, extra || {});
    }

    // POST JSON and surface the server's message / validation errors
    async function postJson(url, payload, fallback) {
        let res;
        try {
            res = await fetch(url, {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
        } catch (e) {
            throw new Error(fallback);
        }
        let data = null;
        try { data = await res.json(); } catch (e) { /* non-JSON */ }
        if (!res.ok) {
            const msg = data?.errors ? Object.values(data.errors).flat().join('\n') : (data?.message || fallback);
            throw new Error(msg);
        }
        return data || {};
    }

    // Formatters
    const formatMoney = (num) => 'KES ' + (Number(num) || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Date-only strings (YYYY-MM-DD) are parsed as local dates so they never shift a day
    const formatDate = (dateStr) => {
        if (!dateStr) return '-';
        const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(dateStr));
        const d = m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : new Date(dateStr);
        return isNaN(d) ? '-' : d.toLocaleDateString();
    };

    function localToday() {
        const d = new Date();
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    }

    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const msgEl = document.getElementById('toastMessage');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');

        toast.className = `fixed top-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 print:hidden ${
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

    // Default dates for forms (local date, not UTC)
    const today = localToday();
    document.getElementById('expDate').value = today;
    document.getElementById('usgDate').value = today;
    document.getElementById('purDate').value = today;

    // Refresh the "Generated on" stamp with the viewer's local time when printing
    window.addEventListener('beforeprint', () => {
        document.getElementById('printDate').innerText = new Date().toLocaleString();
    });

    // Check Low Stock Warning
    function updateLowStockBanner() {
        const lowItems = stockItems.filter(item => Number(item.current_quantity) < 5);
        const banner = document.getElementById('lowStockBanner');
        const listText = document.getElementById('lowStockListText');

        if (lowItems.length > 0) {
            listText.innerText = lowItems.map(i => `${i.name} (${i.current_quantity} ${i.unit || ''})`).join(', ');
            banner.classList.remove('hidden');
            banner.classList.add('flex');
        } else {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        }
    }

    // Populate Dynamic Select Options
    function populateDropdowns() {
        const usgSelect = document.getElementById('usgStockItemId');
        usgSelect.innerHTML = '<option value="">Select Item from Stock...</option>' +
            stockItems.map(s => `<option value="${esc(s.id)}">${esc(s.name)} (${esc(s.current_quantity)} ${esc(s.unit || '')} remaining)</option>`).join('');

        const purSelect = document.getElementById('purStockItemId');
        purSelect.innerHTML = '<option value="">No, this is a one-off purchase</option>' +
            stockItems.map(s => `<option value="${esc(s.id)}">Restock: ${esc(s.name)} (${esc(s.category || 'General')})</option>`).join('');
    }

    // Tab Switcher
    function switchTab(tab) {
        activeTab = tab;

        document.getElementById('printReportTitle').innerText = 'Operations & Finance Report: ' + tab.toUpperCase();

        const tabs = ['expenses', 'stock', 'usage', 'purchases'];
        tabs.forEach(t => {
            const btn = document.getElementById('tabBtn' + t.charAt(0).toUpperCase() + t.slice(1));
            if (t === tab) {
                btn.className = 'tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center bg-slate-100 dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-600';
            } else {
                btn.className = 'tab-btn flex-1 min-w-[120px] py-2.5 px-4 text-sm font-medium rounded-sm transition-colors capitalize text-center text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 border border-transparent';
            }
        });

        document.getElementById('formTitle').innerText = tab === 'usage' ? 'Record Daily Usage' : `Record New ${tab}`;
        document.getElementById('expenseForm').classList.toggle('hidden', tab !== 'expenses');
        document.getElementById('stockForm').classList.toggle('hidden', tab !== 'stock');
        document.getElementById('usageForm').classList.toggle('hidden', tab !== 'usage');
        document.getElementById('purchaseForm').classList.toggle('hidden', tab !== 'purchases');

        renderTable();
    }

    // Toggle Custom Category Input
    function toggleCustomCategory(val) {
        const container = document.getElementById('customCategoryContainer');
        const input = document.getElementById('expCustomCategory');
        if (val === 'Other') {
            container.classList.remove('hidden');
            input.required = true;
        } else {
            container.classList.add('hidden');
            input.required = false;
        }
    }

    // Toggle Purchase Item Name Input
    function togglePurchaseItemName(val) {
        const container = document.getElementById('purItemNameContainer');
        const input = document.getElementById('purItemName');
        if (val) {
            container.classList.add('hidden');
            input.required = false;
        } else {
            container.classList.remove('hidden');
            input.required = true;
        }
    }

    // Render Data Table
    function renderTable() {
        const thead = document.getElementById('tableHead');
        const tbody = document.getElementById('tableBody');

        if (activeTab === 'expenses') {
            thead.innerHTML = `
                <tr>
                    <th class="p-4 print:py-2">Date</th>
                    <th class="p-4 print:py-2">Category</th>
                    <th class="p-4 print:py-2">Description</th>
                    <th class="p-4 print:py-2 text-right">Amount</th>
                </tr>
            `;

            if (expenses.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-slate-500 text-sm font-medium">No records found for expenses.</td></tr>`;
                return;
            }

            tbody.innerHTML = expenses.map(e => `
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 print:hover:bg-transparent transition-colors">
                    <td class="p-4 print:py-2 whitespace-nowrap font-medium text-slate-900 dark:text-white print:text-black">${esc(formatDate(e.expense_date))}</td>
                    <td class="p-4 print:py-2 capitalize">
                        <span class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 print:bg-transparent print:border-none print:p-0 print:text-black px-2 py-0.5 rounded-sm text-[10px] font-semibold tracking-wider">
                            ${esc(e.category)}
                        </span>
                    </td>
                    <td class="p-4 print:py-2 truncate max-w-[200px] text-sm">${esc(e.description || '-')}</td>
                    <td class="p-4 print:py-2 text-right font-semibold text-slate-900 dark:text-white print:text-black tabular-nums">${esc(formatMoney(e.amount))}</td>
                </tr>
            `).join('');
        } else if (activeTab === 'stock') {
            thead.innerHTML = `
                <tr>
                    <th class="p-4 print:py-2">Item Name</th>
                    <th class="p-4 print:py-2">Category</th>
                    <th class="p-4 print:py-2 text-right">Current Stock</th>
                    <th class="p-4 print:py-2 text-center print:hidden">Status</th>
                </tr>
            `;

            if (stockItems.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-slate-500 text-sm font-medium">No records found for stock.</td></tr>`;
                return;
            }

            tbody.innerHTML = stockItems.map(s => {
                const isLow = Number(s.current_quantity) < 5;
                return `
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 print:hover:bg-transparent transition-colors">
                        <td class="p-4 print:py-2 font-medium text-slate-900 dark:text-white print:text-black">${esc(s.name)}</td>
                        <td class="p-4 print:py-2 text-slate-500 dark:text-slate-400 print:text-black text-sm">${esc(s.category || 'General')}</td>
                        <td class="p-4 print:py-2 text-right">
                            <span class="font-semibold tabular-nums ${isLow ? 'text-amber-600 dark:text-amber-500 print:text-black' : 'text-slate-900 dark:text-white print:text-black'}">
                                ${esc(s.current_quantity)} ${esc(s.unit || '')}
                            </span>
                        </td>
                        <td class="p-4 print:py-2 text-center print:hidden">
                            ${isLow ? `
                                <span class="bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/20 px-2.5 py-1 rounded-sm text-[10px] font-semibold uppercase tracking-wider">Low Stock</span>
                            ` : `
                                <span class="bg-slate-50 text-slate-600 border border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600 px-2.5 py-1 rounded-sm text-[10px] font-semibold uppercase tracking-wider">Healthy</span>
                            `}
                        </td>
                    </tr>
                `;
            }).join('');
        } else if (activeTab === 'usage') {
            thead.innerHTML = `
                <tr>
                    <th class="p-4 print:py-2">Date</th>
                    <th class="p-4 print:py-2">Item Used</th>
                    <th class="p-4 print:py-2 text-center">Qty Deducted</th>
                    <th class="p-4 print:py-2">Notes</th>
                </tr>
            `;

            if (usageLogs.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-slate-500 text-sm font-medium">No records found for stock usage.</td></tr>`;
                return;
            }

            tbody.innerHTML = usageLogs.map(u => `
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 print:hover:bg-transparent transition-colors">
                    <td class="p-4 print:py-2 whitespace-nowrap font-medium text-slate-900 dark:text-white print:text-black">${esc(formatDate(u.usage_date))}</td>
                    <td class="p-4 print:py-2 font-medium text-slate-900 dark:text-white print:text-black">${esc(u.stock_item_name || u.item_name || 'Deleted Item')}</td>
                    <td class="p-4 print:py-2 text-center font-semibold text-slate-600 dark:text-slate-300 print:text-black tabular-nums">-${esc(u.quantity_used)} ${esc(u.stock_item_unit || '')}</td>
                    <td class="p-4 print:py-2 text-slate-500 dark:text-slate-400 print:text-black truncate max-w-[200px] text-sm">${esc(u.notes || '-')}</td>
                </tr>
            `).join('');
        } else if (activeTab === 'purchases') {
            thead.innerHTML = `
                <tr>
                    <th class="p-4 print:py-2">Date</th>
                    <th class="p-4 print:py-2">Item (Supplier)</th>
                    <th class="p-4 print:py-2">Qty</th>
                    <th class="p-4 print:py-2 text-right">Cost</th>
                </tr>
            `;

            if (purchases.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-slate-500 text-sm font-medium">No records found for purchases.</td></tr>`;
                return;
            }

            tbody.innerHTML = purchases.map(p => `
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 print:hover:bg-transparent transition-colors">
                    <td class="p-4 print:py-2 whitespace-nowrap font-medium text-slate-900 dark:text-white print:text-black">${esc(formatDate(p.purchase_date))}</td>
                    <td class="p-4 print:py-2">
                        <div class="font-medium text-slate-900 dark:text-white print:text-black">${esc(p.item_name)}</div>
                        ${p.supplier ? `<div class="text-[10px] text-slate-500 uppercase tracking-wider mt-0.5 print:text-black">From: ${esc(p.supplier)}</div>` : ''}
                    </td>
                    <td class="p-4 print:py-2 font-medium print:text-black tabular-nums">${esc(p.quantity)}</td>
                    <td class="p-4 print:py-2 text-right font-semibold text-slate-900 dark:text-white print:text-black tabular-nums">${esc(formatMoney(p.total_cost))}</td>
                </tr>
            `).join('');
        }
    }

    // --- Form Submissions ---
    async function handleExpenseSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('expSubmitBtn');
        btn.disabled = true;

        let category = document.getElementById('expCategory').value;
        if (category === 'Other') {
            const custom = document.getElementById('expCustomCategory').value.trim();
            if (!custom) {
                showToast('error', 'Please specify the custom category name.');
                btn.disabled = false;
                return;
            }
            category = custom;
        }

        const payload = {
            category: category,
            amount: document.getElementById('expAmount').value,
            expense_date: document.getElementById('expDate').value,
            description: document.getElementById('expDescription').value
        };

        try {
            const data = await postJson('/api/admin/expenses', payload, 'Failed to add expense. Please try again.');

            expenses.unshift(data.expense || payload);
            showToast('success', 'Expense recorded successfully.');

            document.getElementById('expenseForm').reset();
            document.getElementById('expDate').value = today;
            toggleCustomCategory('water bill');
            renderTable();
        } catch (err) {
            showToast('error', err.message);
        } finally {
            btn.disabled = false;
        }
    }

    async function handleStockSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('stkSubmitBtn');
        btn.disabled = true;

        const payload = {
            name: document.getElementById('stkName').value,
            category: document.getElementById('stkCategory').value,
            current_quantity: document.getElementById('stkQty').value,
            unit: document.getElementById('stkUnit').value
        };

        try {
            const data = await postJson('/api/admin/stock', payload, 'Failed to add stock item.');
            const created = data.stock || data.item;

            showToast('success', 'New item added to inventory.');
            document.getElementById('stockForm').reset();

            // New items need their real id (for the usage / restock dropdowns). If the API
            // didn't return the record, reload to pick it up from the database.
            if (!created || created.id === undefined) {
                setTimeout(() => window.location.reload(), 800);
                return;
            }

            stockItems.unshift(created);
            populateDropdowns();
            updateLowStockBanner();
            renderTable();
        } catch (err) {
            showToast('error', err.message);
        } finally {
            btn.disabled = false;
        }
    }

    async function handleUsageSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('usgSubmitBtn');
        btn.disabled = true;

        const stockItemId = document.getElementById('usgStockItemId').value;
        const qtyUsed = document.getElementById('usgQty').value;

        const payload = {
            stock_item_id: stockItemId,
            quantity_used: qtyUsed,
            usage_date: document.getElementById('usgDate').value,
            notes: document.getElementById('usgNotes').value
        };

        try {
            const data = await postJson('/api/admin/stock-usage', payload, 'Failed to record stock usage.');

            // Deduct locally
            const targetStock = stockItems.find(s => String(s.id) === String(stockItemId));
            if (targetStock) {
                targetStock.current_quantity = Math.max(0, Number(targetStock.current_quantity) - Number(qtyUsed));
                payload.stock_item_name = targetStock.name;
                payload.stock_item_unit = targetStock.unit;
            }

            usageLogs.unshift(data.usage || payload);
            showToast('success', 'Stock usage recorded and inventory deducted.');

            document.getElementById('usageForm').reset();
            document.getElementById('usgDate').value = today;
            populateDropdowns();
            updateLowStockBanner();
            renderTable();
        } catch (err) {
            showToast('error', err.message);
        } finally {
            btn.disabled = false;
        }
    }

    async function handlePurchaseSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('purSubmitBtn');
        btn.disabled = true;

        const stockItemId = document.getElementById('purStockItemId').value;
        let itemName = document.getElementById('purItemName').value.trim();

        if (stockItemId) {
            const matched = stockItems.find(s => String(s.id) === String(stockItemId));
            if (matched) itemName = matched.name;
        }

        if (!itemName) {
            showToast('error', 'Please enter the item name.');
            btn.disabled = false;
            return;
        }

        const payload = {
            stock_item_id: stockItemId || null,
            item_name: itemName,
            quantity: document.getElementById('purQty').value,
            total_cost: document.getElementById('purTotalCost').value,
            supplier: document.getElementById('purSupplier').value,
            purchase_date: document.getElementById('purDate').value
        };

        try {
            const data = await postJson('/api/admin/purchases', payload, 'Failed to record purchase.');

            // If restocked existing item, add quantity locally
            if (stockItemId) {
                const targetStock = stockItems.find(s => String(s.id) === String(stockItemId));
                if (targetStock) {
                    targetStock.current_quantity = Number(targetStock.current_quantity) + Number(payload.quantity);
                }
            }

            purchases.unshift(data.purchase || payload);
            showToast('success', 'Purchase logged and stock updated.');

            document.getElementById('purchaseForm').reset();
            document.getElementById('purDate').value = today;
            togglePurchaseItemName('');
            populateDropdowns();
            updateLowStockBanner();
            renderTable();
        } catch (err) {
            showToast('error', err.message);
        } finally {
            btn.disabled = false;
        }
    }

    // Initialization
    populateDropdowns();
    updateLowStockBanner();
    togglePurchaseItemName('');   // item name is required until a restock item is picked
    switchTab('expenses');
</script>

</x-layouts.admin>