<x-layouts.admin title="Operations Tracker | Admin">

@php
    // Fetch initial active orders server-side
    try {
        $orders = \Illuminate\Support\Facades\DB::table('orders')
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($order) {
                $order->customer = \Illuminate\Support\Facades\DB::table('customers')
                    ->where('id', $order->customer_id)
                    ->first();

                $order->items = \Illuminate\Support\Facades\DB::table('order_items')
                    ->leftJoin('pricing_rules', 'order_items.pricing_rule_id', '=', 'pricing_rules.id')
                    ->where('order_items.order_id', $order->id)
                    ->select('order_items.quantity', 'pricing_rules.item_name')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'quantity' => $item->quantity,
                            'pricing_rule' => ['item_name' => $item->item_name],
                        ];
                    });

                return $order;
            });
    } catch (\Throwable $e) {
        \Log::error('Operations tracker load failed: ' . $e->getMessage());
        $orders = collect([]);
    }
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
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200"></p>
    </div>

    <!-- ================= HEADER & SCANNER AREA ================= -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Operations Tracker
            </h2>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Manage active orders and scan barcodes to update progress.</p>
        </div>

        <div class="flex items-center gap-3 w-full md:w-auto">
            <form onsubmit="handleScanSubmit(event)" class="relative w-full md:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 21l-4.35-4.35M19 11a8 8 0 11-16 0 8 8 0 0116 0z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </div>
                <input
                    type="text"
                    id="barcodeInput"
                    autofocus
                    placeholder="Scan Barcode..."
                    class="w-full pl-9 pr-8 py-2 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm focus:ring-1 focus:ring-slate-400 focus:border-slate-400 text-sm font-medium uppercase transition-colors outline-none dark:text-white"
                />
                <div id="scanSpinner" class="hidden absolute right-3 top-2.5">
                    <svg class="animate-spin w-4 h-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </div>
            </form>

            <button onclick="fetchOrders()" title="Refresh" class="p-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-700/50 rounded-sm transition-colors flex items-center justify-center">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>
        </div>
    </div>

    <!-- ================= GRID OF ACTIVE ORDERS ================= -->
    <div id="ordersGrid" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
        <!-- Rendered via Javascript -->
    </div>

    <!-- ================= SCANNED ORDER MODAL ================= -->
    <div id="scanModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 shadow-xl w-full max-w-xl flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-start bg-slate-50 dark:bg-slate-900/40">
                <div>
                    <h3 id="smTitle" class="text-lg font-semibold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 21l-4.35-4.35M19 11a8 8 0 11-16 0 8 8 0 0116 0z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span></span>
                    </h3>
                    <p id="smClient" class="text-sm text-slate-500 mt-1"></p>
                </div>
                <span id="smStatus" class="px-2 py-1 rounded-sm text-[10px] font-semibold uppercase tracking-wider border"></span>
            </div>

            <div class="p-5 overflow-y-auto flex-1">
                <h4 class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-3">Update Status</h4>
                <div id="smButtonsContainer" class="grid grid-cols-2 gap-2.5">
                    <!-- Buttons generated via JS -->
                </div>
            </div>

            <div class="p-4 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button onclick="closeModal('scanModal')" class="px-6 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-sm font-medium text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Close Scanner
                </button>
            </div>
        </div>
    </div>

    <!-- ================= M-PESA PAYMENT MODAL ================= -->
    <div id="mpesaModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 shadow-xl w-full max-w-sm overflow-hidden flex flex-col">
            <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 flex justify-between items-center">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2" /><path d="M12 18h.01" stroke-linecap="round" /></svg>
                    M-Pesa Checkout
                </h3>
                <button onclick="closeModal('mpesaModal')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors" aria-label="Close">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <form onsubmit="triggerSTKPush(event)" class="p-5 sm:p-6">
                <div class="mb-5 bg-slate-50 dark:bg-slate-900/50 p-4 rounded-sm border border-slate-200 dark:border-slate-700 text-center">
                    <p class="text-xs font-medium text-slate-500 mb-1">Amount Due</p>
                    <p id="mpesaAmount" class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"></p>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Customer Phone Number</label>
                    <input
                        type="tel"
                        id="mpesaPhone"
                        required
                        class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 dark:text-white transition-all tabular-nums"
                    />
                    <p class="text-xs text-slate-500 mt-2">A payment prompt will be sent instantly to this number.</p>
                </div>

                <button
                    type="submit"
                    id="mpesaBtn"
                    class="w-full bg-emerald-600 text-white font-medium text-sm py-2.5 rounded-sm hover:bg-emerald-700 transition-colors disabled:bg-slate-300 disabled:dark:bg-slate-700 flex justify-center items-center gap-2"
                >
                    <span id="mpesaBtnText">Send M-Pesa Prompt</span>
                </button>
            </form>
        </div>
    </div>

</div>

<script>
    // --- Helpers ---
    function apiHeaders(extra) {
        return Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }, extra || {});
    }

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // --- State ---
    let orders = @json($orders);
    let knownOrderIds = new Set(orders.map(o => o.id));
    let updatingId = null;
    let selectedOrder = null;
    let toastTimer = null;

    const statuses = [
        { value: 'received', label: 'Received' },
        { value: 'washing', label: 'Washing' },
        { value: 'drying', label: 'Drying' },
        { value: 'ironing', label: 'Ironing' },
        { value: 'ready_for_pickup', label: 'Ready for Pickup (Triggers WA)' },
        { value: 'ready_for_delivery', label: 'Ready for Delivery (Triggers WA)' },
        { value: 'delivered', label: 'Completed / Delivered' }
    ];

    // Request browser notification permissions on mount
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }

    // --- Utilities ---
    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const msgEl = document.getElementById('toastMessage');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');

        toast.className = `fixed top-6 right-6 z-[70] flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 print:hidden ${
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

    function getStatusColor(status) {
        switch ((status || '').toLowerCase()) {
            case 'received': return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
            case 'washing':
            case 'drying':
            case 'ironing': return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-500/10 dark:text-blue-400 dark:border-blue-500/20';
            case 'ready_for_pickup':
            case 'ready_for_delivery': return 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-400 dark:border-indigo-500/20';
            default: return 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700';
        }
    }

    function formatTime(dateStr) {
        if (!dateStr) return '';
        return new Date(dateStr).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' });
    }

    function formatMoney(num) {
        return Number(num).toLocaleString();
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        selectedOrder = null;
    }

    // --- Fetch Logic & Polling ---
    async function fetchOrders() {
        try {
            const res = await fetch('/api/staff/pos/orders', { headers: apiHeaders(), credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            // Check for new online orders for notifications
            if (knownOrderIds.size > 0) {
                const newOrders = data.filter(o => !knownOrderIds.has(o.id));
                newOrders.forEach(order => {
                    if (order.special_instructions && order.special_instructions.includes('Distance:')) {
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('🚨 New Kitengela Pickup Request!', {
                                body: `${order.customer?.name} requested a pickup.\n${order.special_instructions}`,
                                icon: '/favicon.ico',
                            });
                        }
                    }
                });
            }

            data.forEach(o => knownOrderIds.add(o.id));
            orders = data;
            renderGrid();
        } catch (err) {
            console.error('Failed to refresh orders', err);
        }
    }

    // Auto-refresh every 30 seconds
    setInterval(fetchOrders, 30000);

    // --- Actions ---
    window.handleStatusChange = async function (orderId, newStatus) {
        updatingId = orderId;
        renderGrid(); // show spinner on select

        try {
            const res = await fetch(`/api/staff/pos/orders/${orderId}/status`, {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ status: newStatus })
            });

            if (!res.ok) throw new Error();

            if (newStatus === 'delivered' || newStatus === 'cancelled') {
                orders = orders.filter(o => o.id !== orderId);
                if (selectedOrder?.id === orderId) closeModal('scanModal');
            } else {
                orders = orders.map(o => o.id === orderId ? { ...o, status: newStatus } : o);
                if (selectedOrder?.id === orderId) {
                    selectedOrder.status = newStatus;
                    renderScanModalDetails();
                }
            }
        } catch (err) {
            showToast('error', 'Failed to update status. Check connection.');
        } finally {
            updatingId = null;
            renderGrid();
        }
    };

    window.openPaymentModal = function (orderId) {
        selectedOrder = orders.find(o => o.id === orderId);
        if (!selectedOrder) return;

        document.getElementById('mpesaAmount').innerText = `KES ${formatMoney(selectedOrder.total_amount)}`;
        document.getElementById('mpesaPhone').value = selectedOrder.customer?.phone || '';

        const modal = document.getElementById('mpesaModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.triggerSTKPush = async function (e) {
        e.preventDefault();
        if (!selectedOrder) return;

        const btn = document.getElementById('mpesaBtn');
        const text = document.getElementById('mpesaBtnText');
        const phone = document.getElementById('mpesaPhone').value;

        btn.disabled = true;
        text.innerHTML = `<svg class="animate-spin w-4 h-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Sending...`;

        try {
            const res = await fetch('/api/staff/mpesa/pay', {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ order_id: selectedOrder.id, phone: phone })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Failed');

            showToast('success', 'STK Push sent! Waiting for customer PIN.');
            closeModal('mpesaModal');
        } catch (err) {
            showToast('error', `Error: ${err.message}`);
        } finally {
            btn.disabled = false;
            text.innerText = 'Send M-Pesa Prompt';
        }
    };

    window.handleScanSubmit = async function (e) {
        e.preventDefault();
        const input = document.getElementById('barcodeInput');
        const barcode = input.value.trim();
        if (!barcode) return;

        input.disabled = true;
        document.getElementById('scanSpinner').classList.remove('hidden');

        try {
            const res = await fetch(`/api/staff/pos/orders/scan/${encodeURIComponent(barcode)}`, {
                headers: apiHeaders(),
                credentials: 'same-origin'
            });
            if (!res.ok) {
                let message = 'Order not found';
                try { message = (await res.json()).message || message; } catch (_) { /* non-JSON */ }
                throw new Error(message);
            }

            selectedOrder = await res.json();
            input.value = '';

            renderScanModalDetails();
            const modal = document.getElementById('scanModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

        } catch (err) {
            showToast('error', err.message);
        } finally {
            input.disabled = false;
            input.focus();
            document.getElementById('scanSpinner').classList.add('hidden');
        }
    };

    function renderScanModalDetails() {
        if (!selectedOrder) return;

        document.getElementById('smTitle').querySelector('span').innerText = selectedOrder.order_number;
        document.getElementById('smClient').innerHTML = `Client: <span class="font-medium text-slate-800 dark:text-slate-200">${esc(selectedOrder.customer?.name)}</span> (${esc(selectedOrder.customer?.phone)})`;

        const statusBadge = document.getElementById('smStatus');
        statusBadge.className = `px-2 py-1 rounded-sm text-[10px] font-semibold uppercase tracking-wider border ${getStatusColor(selectedOrder.status)}`;
        statusBadge.innerText = (selectedOrder.status || '').replace(/_/g, ' ');

        const buttonsContainer = document.getElementById('smButtonsContainer');
        buttonsContainer.innerHTML = statuses.map(s => {
            const isCurrent = selectedOrder.status === s.value;
            const isUpdating = updatingId === selectedOrder.id;
            const classes = isCurrent
                ? 'bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-500 border-slate-200 dark:border-slate-600 cursor-not-allowed'
                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-600 hover:border-slate-400 hover:text-slate-900 dark:hover:border-slate-400 dark:hover:text-white';

            return `
                <button
                    ${(isCurrent || isUpdating) ? 'disabled' : ''}
                    onclick="handleStatusChange(${selectedOrder.id}, '${s.value}')"
                    class="p-3 rounded-sm border text-xs font-semibold transition-colors flex items-center justify-center text-center ${classes}"
                >
                    ${s.label.split(' (')[0]}
                </button>
            `;
        }).join('');
    }

    function renderGrid() {
        const grid = document.getElementById('ordersGrid');

        if (orders.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full py-20 flex flex-col items-center justify-center bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 border-dashed rounded-md">
                    <svg class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <p class="text-slate-600 dark:text-slate-300 font-medium text-sm">No active orders right now.</p>
                    <p class="text-xs text-slate-500 mt-1">New orders will appear here automatically.</p>
                </div>
            `;
            return;
        }

        grid.innerHTML = orders.map(order => {
            const isOnline = order.special_instructions && order.special_instructions.includes('Distance:');
            const isUpdating = updatingId === order.id;

            let paymentBadge = '';
            if (order.payment_status === 'paid') {
                paymentBadge = `<span class="bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20 text-[10px] px-2 py-0.5 rounded-sm font-semibold uppercase tracking-wider flex items-center gap-1"><svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" /></svg> Paid</span>`;
            } else {
                paymentBadge = `<span class="bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20 text-[10px] px-2 py-0.5 rounded-sm font-semibold uppercase tracking-wider">Unpaid</span>`;
            }

            const mpesaBtn = order.payment_status !== 'paid' ? `
                <button onclick="openPaymentModal(${order.id})" class="mt-2 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-400 dark:hover:bg-emerald-500/20 px-2.5 py-1 rounded-sm transition-colors uppercase tracking-wider flex items-center gap-1.5">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2" /><path d="M12 18h.01" stroke-linecap="round" /></svg> M-Pesa
                </button>
            ` : '';

            const distanceBanner = isOnline ? `
                <div class="px-5 pt-4 pb-0">
                    <div class="bg-indigo-50/50 dark:bg-indigo-900/10 border border-indigo-100 dark:border-indigo-800/50 rounded-sm p-3 relative">
                        <div class="flex items-center gap-2 mb-1.5 text-indigo-700 dark:text-indigo-400">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" /><circle cx="12" cy="10" r="3" /></svg>
                            <p class="text-[10px] font-semibold uppercase tracking-wider">Online Pickup Request</p>
                        </div>
                        <p class="text-xs font-medium text-slate-700 dark:text-slate-300 leading-relaxed">${esc(order.special_instructions)}</p>
                        ${order.collection_time ? `
                            <div class="mt-2 pt-2 border-t border-indigo-100 dark:border-indigo-800/50 flex justify-between items-center">
                                <span class="text-[10px] font-medium text-indigo-500 uppercase">Requested For:</span>
                                <span class="text-xs font-semibold text-indigo-700 dark:text-indigo-300">${esc(formatTime(order.collection_time))}</span>
                            </div>
                        ` : ''}
                    </div>
                </div>
            ` : '';

            const itemsList = (order.items || []).map(item => `
                <div class="flex justify-between items-center text-sm">
                    <span class="text-slate-700 dark:text-slate-300 font-medium">${esc(item.pricing_rule?.item_name || 'Service Item')}</span>
                    <span class="text-slate-500 font-semibold tabular-nums">x${esc(item.quantity)}</span>
                </div>
            `).join('');

            const selectOptions = statuses.map(s => `<option value="${s.value}" ${order.status === s.value ? 'selected' : ''}>${s.label}</option>`).join('');

            const selectIcon = isUpdating
                ? `<svg class="animate-spin w-4 h-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`
                : `<svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M19 9l-7 7-7-7"></path></svg>`;

            return `
                <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 flex flex-col hover:border-slate-300 dark:hover:border-slate-500 transition-colors">

                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-700/60 bg-slate-50/50 dark:bg-slate-900/20 flex justify-between items-start">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="text-[10px] font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider bg-slate-200/50 dark:bg-slate-700 px-2 py-0.5 rounded-sm border border-slate-200 dark:border-slate-600">
                                    ${esc(order.order_number)}
                                </span>
                                ${paymentBadge}
                            </div>
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white leading-tight">${esc(order.customer?.name)}</h3>
                            <p class="text-xs font-medium text-slate-500 mt-0.5">${esc(order.customer?.phone)}</p>
                        </div>
                        <div class="text-right flex flex-col items-end">
                            <p class="text-lg font-semibold text-slate-900 dark:text-white tabular-nums">
                                KES ${formatMoney(order.total_amount)}
                            </p>
                            ${mpesaBtn}
                        </div>
                    </div>

                    ${distanceBanner}

                    <div class="p-4 sm:p-5 flex-1 mt-auto">
                        <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-3">Order Contents</p>
                        <div class="space-y-1.5">
                            ${itemsList}
                        </div>
                    </div>

                    <div class="p-4 border-t border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/20">
                        <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Update Stage</label>
                        <div class="relative">
                            <select
                                onchange="handleStatusChange(${order.id}, this.value)"
                                ${isUpdating ? 'disabled' : ''}
                                class="w-full appearance-none bg-white dark:bg-slate-900 border ${isUpdating ? 'border-slate-300 opacity-70' : 'border-slate-200 dark:border-slate-600'} rounded-sm py-2 pl-3 pr-8 text-sm font-medium text-slate-900 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all cursor-pointer disabled:cursor-not-allowed"
                            >
                                ${selectOptions}
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                ${selectIcon}
                            </div>
                        </div>
                    </div>

                </div>
            `;
        }).join('');
    }

    // Initialize UI
    renderGrid();

</script>

</x-layouts.admin>