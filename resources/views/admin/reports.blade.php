<x-layouts.admin title="Reports & Analytics | Admin">

@php
    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set) – inner SVG markup keyed by name
     |--------------------------------------------------------------------------
     */
    $iconPaths = [
        'bar-chart'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'dollar-sign' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
        'archive'     => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
        'users'       => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
        'table'       => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/>',
        'pdf'         => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6"/><path d="M10 13H8v4h2a1 1 0 001-1v-2a1 1 0 00-1-1zM14 13h-2v4h2"/>',
        'csv'         => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6M8 13v4M12 13v4M16 13v4M8 15h8"/>',
        'x'           => '<path d="M18 6L6 18M6 6l12 12"/>',
        'check'       => '<polyline points="20 6 9 17 4 12"/>',
        'alert'       => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
    ];

    $icon = function (string $name, string $class = 'w-4 h-4') use ($iconPaths) {
        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$iconPaths[$name].'</svg>';
    };

    $spinner = function (string $class = 'w-4 h-4') {
        return '<svg class="animate-spin '.$class.'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
    };

    /*
     |--------------------------------------------------------------------------
     | Report catalogue (static – the actual data is generated on demand by the
     | export endpoint, so there is no initial dataset to preload here)
     |--------------------------------------------------------------------------
     */
    $reportCategories = [
        [
            'title' => 'Financial & Revenue',
            'icon'  => $icon('dollar-sign', 'w-5 h-5 text-emerald-600 dark:text-emerald-400'),
            'reports' => [
                ['id' => 'sales_summary', 'title' => 'Sales & Revenue Summary', 'desc' => 'Total income grouped by payment methods (Cash, M-Pesa, Card) and overall revenue trends.'],
                ['id' => 'profit_loss',   'title' => 'Income vs. Expenses (P&L)', 'desc' => 'Net profit calculation showing total incoming revenue minus recorded operating expenses.'],
                ['id' => 'debtors',       'title' => 'Outstanding Balances (Debtors)', 'desc' => 'List of customers with unpaid balances for collected garments or active credit accounts.'],
                ['id' => 'tax_vat',       'title' => 'Tax & VAT Summary', 'desc' => 'Total taxable income and estimated VAT collected for accounting and KRA compliance.'],
            ],
        ],
        [
            'title' => 'Operations & Inventory',
            'icon'  => $icon('archive', 'w-5 h-5 text-indigo-600 dark:text-indigo-400'),
            'reports' => [
                ['id' => 'uncollected',        'title' => 'Uncollected / Abandoned Garments', 'desc' => 'Orders marked as "Ready" for over 30 days that have not been picked up or paid for.'],
                ['id' => 'service_popularity', 'title' => 'Service Popularity Breakdown', 'desc' => 'Analysis of which services (e.g., Wash & Fold, Dry Clean, Ironing) generate the most volume.'],
                ['id' => 'turnaround',         'title' => 'Average Turnaround Time', 'desc' => 'Measures the time taken from order creation to "Ready for Collection" to identify bottlenecks.'],
            ],
        ],
        [
            'title' => 'Customer Insights',
            'icon'  => $icon('users', 'w-5 h-5 text-orange-600 dark:text-orange-400'),
            'reports' => [
                ['id' => 'top_customers',      'title' => 'Top Customers (Loyalty)', 'desc' => 'Highest spending and most frequent customers over the selected period.'],
                ['id' => 'customer_retention', 'title' => 'New vs. Returning Customers', 'desc' => 'Tracks how many new registrations converted into repeat clients.'],
            ],
        ],
    ];

    $inputClass = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all';
@endphp

<div class="w-full h-full pb-12 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('bar-chart', 'w-5 h-5 text-slate-500') !!}
                Reports &amp; Analytics
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">
                View live data tables, then export as branded PDFs or CSV spreadsheets.
            </p>
        </div>
    </div>

    {{-- Global Date Filter --}}
    <div class="mb-8 bg-white dark:bg-slate-800 p-5 rounded-md border border-slate-200 dark:border-slate-700">
        <div class="flex items-center gap-2 mb-4">
            {!! $icon('calendar', 'w-4 h-4 text-slate-500') !!}
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white uppercase tracking-wider">Global Date Filter</h2>
        </div>

        <div class="flex flex-wrap gap-4 items-end">
            <div class="w-full sm:w-48">
                <label for="dateFilter" class="block text-xs font-semibold text-slate-500 mb-1.5">Quick Select</label>
                <select id="dateFilter" class="{{ $inputClass }}">
                    <option value="today">Today</option>
                    <option value="this_week">This Week</option>
                    <option value="this_month" selected>This Month</option>
                    <option value="this_year">This Year</option>
                    <option value="all_time">All Time</option>
                    <option value="custom">Custom Range...</option>
                </select>
            </div>

            <div id="customRange" class="hidden contents">
                <div class="w-full sm:w-40 animate-in fade-in zoom-in duration-200">
                    <label for="customStart" class="block text-xs font-semibold text-slate-500 mb-1.5">Start Date</label>
                    <input type="date" id="customStart" class="{{ $inputClass }}">
                </div>
                <div class="w-full sm:w-40 animate-in fade-in zoom-in duration-200">
                    <label for="customEnd" class="block text-xs font-semibold text-slate-500 mb-1.5">End Date</label>
                    <input type="date" id="customEnd" class="{{ $inputClass }}">
                </div>
            </div>
        </div>
    </div>

    {{-- LIVE TABLE PREVIEW (hidden until a report is selected) --}}
    <div id="previewPanel" class="hidden mb-8 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-md shadow-sm overflow-hidden animate-in fade-in slide-in-from-top-4 duration-300">
        <div class="bg-slate-900 text-white p-4 sm:p-5 flex justify-between items-center gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                {!! $icon('table', 'w-5 h-5 text-indigo-400 shrink-0') !!}
                <h3 class="text-base font-semibold truncate"><span id="previewTitle"></span> — Preview Table</h3>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <button type="button" id="previewPdfBtn" data-export-btn
                    class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold py-1.5 px-3 rounded-sm flex items-center gap-1.5 transition-colors disabled:opacity-50">
                    {!! $icon('pdf', 'w-3.5 h-3.5') !!} PDF
                </button>
                <button type="button" id="previewCsvBtn" data-export-btn
                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold py-1.5 px-3 rounded-sm flex items-center gap-1.5 transition-colors disabled:opacity-50">
                    {!! $icon('csv', 'w-3.5 h-3.5') !!} CSV
                </button>
                <button type="button" id="previewCloseBtn" aria-label="Close Preview"
                    class="text-slate-400 hover:text-white p-1 transition-colors ml-2">
                    {!! $icon('x', 'w-5 h-5') !!}
                </button>
            </div>
        </div>

        <div class="p-5">
            {{-- Loading --}}
            <div id="previewLoading" class="hidden flex-col items-center justify-center py-12 text-slate-500 dark:text-slate-400 gap-3">
                {!! $spinner('w-6 h-6 text-indigo-600') !!}
                <span class="text-sm font-medium">Loading report records...</span>
            </div>

            {{-- Table --}}
            <div id="previewContent" class="hidden">
                <div class="overflow-x-auto max-h-[450px]">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr id="previewHead" class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 sticky top-0"></tr>
                        </thead>
                        <tbody id="previewBody" class="divide-y divide-slate-100 dark:divide-slate-700/60"></tbody>
                    </table>
                </div>
                <div id="previewSummary" class="hidden mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 flex-wrap gap-6 justify-end bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm"></div>
            </div>

            {{-- Empty --}}
            <div id="previewEmpty" class="hidden text-center py-12 text-slate-500 dark:text-slate-400">
                <p class="text-sm font-medium">No records found for the selected date range.</p>
            </div>
        </div>
    </div>

    {{-- Report Categories --}}
    <div class="space-y-8">
        @foreach ($reportCategories as $category)
            <div class="space-y-4">
                <div class="flex items-center gap-2.5 pb-2 border-b border-slate-200 dark:border-slate-700">
                    {!! $category['icon'] !!}
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ $category['title'] }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mt-4">
                    @foreach ($category['reports'] as $report)
                        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md p-5 flex flex-col h-full transition-shadow hover:shadow-sm">
                            <div class="flex-1">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-2">{{ $report['title'] }}</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed mb-6">{{ $report['desc'] }}</p>
                            </div>

                            <div class="space-y-2 pt-4 border-t border-slate-100 dark:border-slate-700/60 mt-auto">
                                <button type="button"
                                    data-view-report="{{ $report['id'] }}"
                                    data-report-title="{{ $report['title'] }}"
                                    class="w-full flex items-center justify-center gap-2 py-2 px-3 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/20 dark:hover:bg-indigo-900/40 text-indigo-700 dark:text-indigo-400 text-xs font-semibold rounded-sm transition-colors border border-indigo-100 dark:border-indigo-900/30">
                                    {!! $icon('table', 'w-3.5 h-3.5') !!} View Table Preview
                                </button>

                                <div class="flex items-center gap-2">
                                    <button type="button" data-export-btn
                                        data-report="{{ $report['id'] }}" data-format="pdf"
                                        class="flex-1 flex items-center justify-center gap-1.5 py-1.5 px-2 bg-red-50 hover:bg-red-100 dark:bg-red-900/20 dark:hover:bg-red-900/40 text-red-700 dark:text-red-400 text-xs font-semibold rounded-sm transition-colors border border-red-100 dark:border-red-900/30 disabled:opacity-50">
                                        {!! $icon('pdf', 'w-3.5 h-3.5') !!} PDF
                                    </button>
                                    <button type="button" data-export-btn
                                        data-report="{{ $report['id'] }}" data-format="csv"
                                        class="flex-1 flex items-center justify-center gap-1.5 py-1.5 px-2 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-900/20 dark:hover:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 text-xs font-semibold rounded-sm transition-colors border border-emerald-100 dark:border-emerald-900/30 disabled:opacity-50">
                                        {!! $icon('csv', 'w-3.5 h-3.5') !!} CSV
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Unified toast container --}}
    <div id="toastContainer" class="fixed bottom-5 right-5 z-[100] flex flex-col gap-2 pointer-events-none"></div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Adjust if your export route lives under /api (e.g. '/api/admin/reports/export')
    const EXPORT_URL = @json(url('/admin/reports/export'));
    const CSRF = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const ICON_PATHS = @json($iconPaths);
    const svg = (name, cls) =>
        `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${ICON_PATHS[name]}</svg>`;
    const SPINNER = (cls) =>
        `<svg class="animate-spin ${cls}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;

    // ---- State ------------------------------------------------------------
    let activeReport = null;   // { id, title }
    let isExporting = false;
    let previewRequestId = 0;  // guards against stale responses

    // ---- Elements ---------------------------------------------------------
    const $ = (id) => document.getElementById(id);
    const dateFilter = $('dateFilter');
    const customRange = $('customRange');
    const customStart = $('customStart');
    const customEnd = $('customEnd');
    const panel = $('previewPanel');
    const loadingEl = $('previewLoading');
    const contentEl = $('previewContent');
    const emptyEl = $('previewEmpty');

    // ---- Helpers ----------------------------------------------------------
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    function showToast(message, type = 'success') {
        const isError = type === 'error';
        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-md shadow-lg text-sm font-medium text-white transition-all duration-300 translate-y-2 opacity-0 '
            + (isError ? 'bg-red-600' : 'bg-emerald-600');
        toast.innerHTML = svg(isError ? 'alert' : 'check', 'w-4 h-4 shrink-0') + `<span>${esc(message)}</span>`;
        $('toastContainer').appendChild(toast);
        requestAnimationFrame(() => toast.classList.remove('translate-y-2', 'opacity-0'));
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    // Returns URLSearchParams or null (after toasting) when the custom range is invalid
    function buildParams(reportId, format) {
        const params = new URLSearchParams({ type: reportId, format, filter: dateFilter.value });
        if (dateFilter.value === 'custom') {
            if (!customStart.value || !customEnd.value) {
                showToast('Please select both start and end dates for custom ranges.', 'error');
                return null;
            }
            if (customStart.value > customEnd.value) {
                showToast('Start date cannot be after the end date.', 'error');
                return null;
            }
            params.set('start_date', customStart.value);
            params.set('end_date', customEnd.value);
        }
        return params;
    }

    function setExportButtonsDisabled(disabled) {
        document.querySelectorAll('[data-export-btn]').forEach(b => { b.disabled = disabled; });
    }

    function showPreviewState(state) {
        loadingEl.classList.toggle('hidden', state !== 'loading');
        loadingEl.classList.toggle('flex', state === 'loading');
        contentEl.classList.toggle('hidden', state !== 'content');
        emptyEl.classList.toggle('hidden', state !== 'empty');
    }

    // ---- Date filter UI ---------------------------------------------------
    dateFilter.addEventListener('change', () => {
        customRange.classList.toggle('hidden', dateFilter.value !== 'custom');
    });

    // ---- Table preview ----------------------------------------------------
    function renderPreview(data) {
        const headers = data?.headers || [];
        const rows = data?.rows || [];

        if (!rows.length) { showPreviewState('empty'); return; }

        $('previewHead').innerHTML = headers.map(h =>
            `<th class="p-3 font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider">${esc(h)}</th>`
        ).join('');

        $('previewBody').innerHTML = rows.map(row =>
            `<tr class="hover:bg-slate-50/80 dark:hover:bg-slate-900/40 transition-colors">` +
            (Array.isArray(row) ? row : Object.values(row)).map(cell =>
                `<td class="p-3 text-slate-600 dark:text-slate-300 font-normal whitespace-nowrap">${esc(cell)}</td>`
            ).join('') + `</tr>`
        ).join('');

        const summaryEl = $('previewSummary');
        const entries = data.summary ? Object.entries(data.summary) : [];
        if (entries.length) {
            summaryEl.innerHTML = entries.map(([label, val]) => `
                <div class="text-right">
                    <span class="block text-xs text-slate-400 uppercase tracking-wider">${esc(label)}</span>
                    <span class="text-sm font-semibold text-slate-900 dark:text-white">${esc(val)}</span>
                </div>`).join('');
            summaryEl.classList.remove('hidden');
            summaryEl.classList.add('flex');
        } else {
            summaryEl.classList.add('hidden');
            summaryEl.classList.remove('flex');
            summaryEl.innerHTML = '';
        }

        showPreviewState('content');
    }

    async function handleViewTable(reportId, reportTitle) {
        const params = buildParams(reportId, 'json');
        if (!params) return;

        activeReport = { id: reportId, title: reportTitle };
        $('previewTitle').textContent = reportTitle;
        panel.classList.remove('hidden');
        showPreviewState('loading');
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });

        const requestId = ++previewRequestId;

        try {
            const res = await fetch(`${EXPORT_URL}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF(),
                },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (requestId !== previewRequestId) return; // a newer request superseded this one
            renderPreview(data);
        } catch (err) {
            if (requestId !== previewRequestId) return;
            console.error('Failed to load table preview', err);
            showToast('Failed to load table preview.', 'error');
            closePreview();
        }
    }

    function closePreview() {
        previewRequestId++; // invalidate any in-flight request
        activeReport = null;
        panel.classList.add('hidden');
        $('previewHead').innerHTML = '';
        $('previewBody').innerHTML = '';
        $('previewSummary').innerHTML = '';
    }

    // ---- Export (PDF / CSV) -----------------------------------------------
    async function handleExport(reportId, format, btn) {
        if (isExporting) return;

        const params = buildParams(reportId, format);
        if (!params) return;

        isExporting = true;
        setExportButtonsDisabled(true);

        // Swap the clicked card button's content for a spinner
        const originalHtml = btn ? btn.innerHTML : null;
        const isCardBtn = btn && btn.hasAttribute('data-report');
        if (btn && isCardBtn) btn.innerHTML = SPINNER('w-3.5 h-3.5') + '...';

        try {
            const res = await fetch(`${EXPORT_URL}?${params.toString()}`, {
                headers: {
                    'Accept': format === 'pdf' ? 'application/pdf' : 'text/csv',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF(),
                },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const raw = await res.blob();
            const blob = new Blob([raw], { type: format === 'pdf' ? 'application/pdf' : 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', `${reportId}_${new Date().toISOString().slice(0, 10)}.${format}`);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);

            showToast(`${format.toUpperCase()} export ready.`, 'success');
        } catch (err) {
            console.error('Export failed', err);
            showToast('Failed to generate report export.', 'error');
        } finally {
            if (btn && isCardBtn) btn.innerHTML = originalHtml;
            isExporting = false;
            setExportButtonsDisabled(false);
        }
    }

    // ---- Event wiring (delegation) ----------------------------------------
    document.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('[data-view-report]');
        if (viewBtn) {
            handleViewTable(viewBtn.dataset.viewReport, viewBtn.dataset.reportTitle);
            return;
        }

        const exportBtn = e.target.closest('[data-export-btn][data-report]');
        if (exportBtn) {
            handleExport(exportBtn.dataset.report, exportBtn.dataset.format, exportBtn);
        }
    });

    $('previewPdfBtn').addEventListener('click', (e) => {
        if (activeReport) handleExport(activeReport.id, 'pdf', e.currentTarget);
    });
    $('previewCsvBtn').addEventListener('click', (e) => {
        if (activeReport) handleExport(activeReport.id, 'csv', e.currentTarget);
    });
    $('previewCloseBtn').addEventListener('click', closePreview);
})();
</script>

</x-layouts.admin>