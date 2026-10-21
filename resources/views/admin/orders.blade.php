<x-layouts.admin title="Point of Sale (Orders) | Admin">

@php
    // Fetch services and their pricing rules on the server using the correct table names
    try {
        $services = \Illuminate\Support\Facades\DB::table('service_types')->get()->map(function ($service) {
            $service->pricing_rules = \Illuminate\Support\Facades\DB::table('pricing_rules')
                ->where('service_type_id', $service->id)
                ->get();
            return $service;
        });
    } catch (\Throwable $e) {
        \Log::error('POS services load failed: ' . $e->getMessage());
        $services = collect([]);
    }
@endphp

<!-- JSBarcode (used to draw the receipt barcode) -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

{{-- Toast host (unified notification toast) --}}
<div id="toastHost"></div>

<div class="w-full flex flex-col lg:flex-row gap-5 lg:h-[calc(100vh-7rem)] font-sans pb-12 lg:pb-0 bg-[#F4F5F7] dark:bg-slate-900">

    <!-- ================= LEFT PANEL: SERVICE MENU ================= -->
    <div class="flex-1 bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 flex flex-col overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between bg-slate-50 dark:bg-slate-900/40">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 8l8-4.2L20 8v8l-8 4.2L4 16V8z" stroke-linejoin="round" /><path d="M4 8l8 4 8-4M12 12v8.2" stroke-linejoin="round" /></svg>
                Services &amp; Items
            </h2>
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Select to add</span>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-8 custom-scrollbar">
            @forelse ($services as $service)
                <div>
                    <div class="mb-4 border-b border-slate-100 dark:border-slate-700/50 pb-2">
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200 uppercase tracking-wide">
                            {{ $service->name }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                        @foreach ($service->pricing_rules as $rule)
                            <button
                                type="button"
                                onclick="addToCart({{ (int) $rule->id }}, @js($service->name), @js($rule->item_name), {{ (float) $rule->price }})"
                                class="group flex flex-col justify-between text-left p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-sm hover:border-slate-400 dark:hover:border-slate-500 hover:shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-slate-400 focus:border-transparent"
                            >
                                <div class="flex justify-between w-full items-start gap-2 mb-3">
                                    <span class="font-medium text-slate-800 dark:text-slate-200 text-sm leading-tight group-hover:text-slate-900 dark:group-hover:text-white transition-colors">
                                        {{ $rule->item_name }}
                                    </span>
                                    <span class="bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-medium px-2 py-0.5 rounded-sm uppercase tracking-wider whitespace-nowrap">
                                        {{ str_replace('_', ' ', $rule->pricing_model) }}
                                    </span>
                                </div>

                                <div class="flex justify-between w-full items-end mt-auto">
                                    <span class="font-semibold text-slate-900 dark:text-white tabular-nums">
                                        KES {{ number_format($rule->price, 0) }}
                                    </span>
                                    <div class="w-6 h-6 rounded-sm bg-slate-50 border border-slate-200 dark:bg-slate-800 dark:border-slate-700 flex items-center justify-center text-slate-400 group-hover:bg-slate-900 group-hover:text-white group-hover:border-slate-900 transition-colors">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 5v14M5 12h14" stroke-linecap="round" /></svg>
                                    </div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-slate-500 text-sm">
                    No services configured yet.
                </div>
            @endforelse
        </div>
    </div>

    <!-- ================= RIGHT PANEL: CART & CHECKOUT ================= -->
    <div class="w-full lg:w-[400px] bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 flex flex-col overflow-hidden">

        <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="6" y="4" width="12" height="17" rx="1.5" /><rect x="9" y="2.5" width="6" height="3" rx="1" /><path d="M9 11h6M9 15h6" stroke-linecap="round" /></svg>
                Current Order
            </h2>
            <span id="cartItemCount" class="text-xs font-medium bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 px-2.5 py-1 rounded-sm">
                0 Items
            </span>
        </div>

        <!-- Cart Items List -->
        <div id="cartItemsContainer" class="flex-1 overflow-y-auto p-0 custom-scrollbar min-h-[250px] lg:min-h-0 divide-y divide-slate-100 dark:divide-slate-700/50">
            <!-- Populated by JS -->
        </div>

        <!-- Checkout Form Area -->
        <div class="border-t border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 z-10 flex-shrink-0 relative">
            <form id="orderForm" onsubmit="handleSubmitOrder(event)">
                <div class="p-4 space-y-4 max-h-[35vh] lg:max-h-[45vh] overflow-y-auto custom-scrollbar">

                    <!-- Customer Input -->
                    <div class="space-y-3">
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="2" width="14" height="20" rx="2" /><path d="M12 18h.01" stroke-linecap="round" /></svg>
                            </div>
                            <input
                                type="tel"
                                id="customerPhone"
                                required
                                placeholder="Customer Phone"
                                class="w-full pl-9 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2 text-sm focus:ring-1 focus:ring-slate-900 dark:focus:ring-slate-400 focus:border-slate-900 dark:focus:border-slate-400 outline-none transition-all tabular-nums"
                                oninput="handlePhoneSearch(this.value)"
                            />
                            <span id="searchSpinner" class="hidden absolute right-3 top-2.5">
                                <div class="w-4 h-4 border-2 border-slate-300 border-t-slate-700 rounded-full animate-spin"></div>
                            </span>
                        </div>

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4" /><path d="M4 20c0-4 4-7 8-7s8 3 8 7" stroke-linecap="round" /></svg>
                            </div>
                            <input
                                type="text"
                                id="customerName"
                                required
                                placeholder="Customer Name"
                                class="w-full pl-9 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2 text-sm focus:ring-1 focus:ring-slate-900 dark:focus:ring-slate-400 focus:border-slate-900 dark:focus:border-slate-400 outline-none transition-all"
                            />
                        </div>

                        <div id="referralCodeContainer" class="hidden relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </div>
                            <input
                                type="text"
                                id="friendReferralCode"
                                placeholder="Referral Code (Optional)"
                                class="w-full pl-9 border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 dark:text-white rounded-sm p-2 text-sm focus:ring-1 focus:ring-slate-900 outline-none uppercase"
                            />
                        </div>
                    </div>

                    <!-- Segmented Toggles (Method & Status) -->
                    <div class="grid grid-cols-2 gap-3 border-t border-slate-100 dark:border-slate-700 pt-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-1.5">Order Method</label>
                            <div class="flex bg-slate-100 dark:bg-slate-900 p-0.5 rounded-sm border border-slate-200 dark:border-slate-700">
                                <button type="button" onclick="setDeliveryMethod('pickup')" id="btnDelPickup" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors capitalize bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-600">Pickup</button>
                                <button type="button" onclick="setDeliveryMethod('delivery')" id="btnDelDelivery" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors capitalize text-slate-500 hover:text-slate-700 dark:text-slate-400 border border-transparent">Delivery</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-1.5">Payment Status</label>
                            <div class="flex bg-slate-100 dark:bg-slate-900 p-0.5 rounded-sm border border-slate-200 dark:border-slate-700">
                                <button type="button" onclick="setPaymentStatus('paid')" id="btnStatPaid" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors uppercase bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-600">Paid</button>
                                <button type="button" onclick="setPaymentStatus('unpaid')" id="btnStatUnpaid" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors uppercase text-slate-500 hover:text-slate-700 dark:text-slate-400 border border-transparent">Unpaid</button>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method & Collection Time -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-1.5">Payment Method</label>
                            <div class="flex bg-slate-100 dark:bg-slate-900 p-0.5 rounded-sm border border-slate-200 dark:border-slate-700">
                                <button type="button" onclick="setPaymentMethod('mpesa')" id="btnPayMpesa" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-slate-600">M-Pesa</button>
                                <button type="button" onclick="setPaymentMethod('cash')" id="btnPayCash" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors text-slate-500 hover:text-slate-700 dark:text-slate-400 border border-transparent">Cash</button>
                                <button type="button" onclick="setPaymentMethod('card')" id="btnPayCard" class="flex-1 py-1.5 text-xs font-medium rounded-sm transition-colors text-slate-500 hover:text-slate-700 dark:text-slate-400 border border-transparent">Card</button>
                            </div>
                        </div>

                        <div>
                            <label id="collectionLabel" class="block text-xs font-medium text-slate-500 mb-1.5">Expected Collection</label>
                            <input
                                type="datetime-local"
                                id="collectionTime"
                                required
                                class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-1.5 text-sm focus:ring-1 focus:ring-slate-900 outline-none"
                            />
                        </div>
                    </div>
                </div>

                <!-- Footer Area for Total and Button -->
                <div class="p-4 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-700">

                    <!-- Loyalty Display -->
                    <div id="loyaltyContainer" class="hidden mb-4 items-center justify-between p-3 rounded-sm border transition-colors cursor-pointer select-none bg-white border-slate-200 dark:bg-slate-800 dark:border-slate-700" onclick="toggleLoyalty()">
                        <div class="flex items-center gap-3">
                            <div id="loyaltyCheckbox" class="w-4 h-4 rounded-sm flex items-center justify-center border bg-white border-slate-300 dark:bg-slate-700 dark:border-slate-600">
                                <!-- Checkmark injected by JS if active -->
                            </div>
                            <div>
                                <p id="loyaltyTitleText" class="text-sm font-medium text-slate-700 dark:text-slate-300">Apply Loyalty Points</p>
                                <p id="loyaltyBalanceText" class="text-xs text-slate-500 tabular-nums"></p>
                            </div>
                        </div>
                        <span id="loyaltyDiscountApplied" class="hidden text-sm font-semibold text-indigo-700 dark:text-indigo-400 tabular-nums"></span>
                    </div>

                    <!-- Ledger Summary -->
                    <div class="space-y-1.5 mb-4">
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-500">Subtotal</span>
                            <span id="summarySubtotal" class="font-medium text-slate-800 dark:text-slate-200 tabular-nums">KES 0</span>
                        </div>
                        <div id="summaryDiscountRow" class="hidden justify-between text-sm">
                            <span class="text-slate-500">Discount</span>
                            <span id="summaryDiscount" class="font-medium text-indigo-600 dark:text-indigo-400 tabular-nums"></span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="checkoutBtn"
                        disabled
                        class="w-full bg-slate-900 dark:bg-indigo-600 text-white font-semibold text-sm p-3 rounded-sm hover:bg-slate-800 dark:hover:bg-indigo-500 transition-colors disabled:opacity-50 flex justify-between items-center group"
                    >
                        <span id="checkoutBtnText">Checkout</span>
                        <div class="flex items-center gap-2">
                            <span id="summaryTotal" class="text-base tabular-nums">KES 0</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 12h16M13 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- ================= RECEIPT MODAL (thermal preview + print) ================= -->
<div id="receiptModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in">
    <div class="bg-white dark:bg-slate-800 shadow-xl rounded-md border border-slate-200 dark:border-slate-700 overflow-hidden w-full max-w-sm flex flex-col max-h-[94vh]">

        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Receipt Preview</h3>

            <div class="flex items-center gap-2">
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider">Paper</span>
                <div class="flex bg-slate-100 dark:bg-slate-900 p-0.5 rounded-sm border border-slate-200 dark:border-slate-700">
                    <button type="button" id="paper58" onclick="setPaperWidth(58)" class="px-3 py-1 text-xs font-medium rounded-sm transition-colors border border-transparent text-slate-500">58mm</button>
                    <button type="button" id="paper80" onclick="setPaperWidth(80)" class="px-3 py-1 text-xs font-medium rounded-sm transition-colors border border-transparent text-slate-500">80mm</button>
                </div>
            </div>
        </div>

        <!-- Paper preview -->
        <div class="flex-1 overflow-y-auto bg-slate-200 dark:bg-slate-900 p-4 flex justify-center custom-scrollbar">
            <iframe id="receiptFrame" title="Receipt" class="bg-white shadow-md border-0" style="width:240px;height:400px;"></iframe>
        </div>

        <div class="p-4 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-200 dark:border-slate-700 space-y-3">
            <label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" id="autoPrintToggle" class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 cursor-pointer" onchange="setAutoPrint(this.checked)">
                Print automatically after checkout
            </label>
            <div class="flex gap-3">
                <button type="button" onclick="closeReceiptModal()" class="flex-1 py-2.5 rounded-sm text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">Close</button>
                <button type="button" onclick="printReceipt()" class="flex-1 py-2.5 rounded-sm text-sm font-medium text-white bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 transition-colors flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" stroke-linecap="round" stroke-linejoin="round" /><rect x="6" y="14" width="12" height="8" rx="1" /></svg>
                    Print Receipt
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // ---------------------------------------------------------------------
    // Business details printed on the receipt (edit these)
    // ---------------------------------------------------------------------
    const BUSINESS = {
        name: 'FRESH MARK',
        tagline: 'Dry Cleaners & Laundry',
        address: 'Kitengela, Kenya',
        phone: '',                       // e.g. '0712 345 678' (hidden when empty)
        footerNote: 'Thank you for choosing Fresh Mark!',
        pickupNote: 'Please present this receipt when collecting your items.'
    };

    // --- Helpers ---
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    let toastTimer = null;
    function showToast(type, message) {
        const ok = type === 'success';
        const host = document.getElementById('toastHost');
        clearTimeout(toastTimer);
        host.innerHTML = `
            <div class="fixed top-6 right-6 z-[70] max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${ok
                ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
                : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'}">
                <p class="text-sm font-medium whitespace-pre-line">${esc(message)}</p>
            </div>`;
        toastTimer = setTimeout(() => { host.innerHTML = ''; }, 4000);
    }

    // --- State ---
    let cart = [];
    let state = {
        customerPhone: '',
        customerName: '',
        customerData: null,
        searchingCustomer: false,
        paymentMethod: 'mpesa',
        paymentStatus: 'paid',
        deliveryMethod: 'pickup',
        useLoyaltyBalance: false,
        friendReferralCode: '',
        collectionTime: ''
    };

    // Initialize Default Collection Time (+48h)
    const initDate = new Date();
    initDate.setHours(initDate.getHours() + 48);
    document.getElementById('collectionTime').value = initDate.toISOString().slice(0, 16);

    // --- Formatters ---
    const formatMoney = num => 'KES ' + Number(num).toLocaleString();

    // --- Cart Actions ---
    function addToCart(ruleId, serviceName, itemName, price) {
        let existing = cart.find(i => i.rule_id === ruleId);
        if (existing) {
            existing.quantity++;
        } else {
            cart.push({
                unique_id: Math.random().toString(36).substring(2, 11),
                rule_id: ruleId,
                service_name: serviceName,
                item_name: itemName,
                price: parseFloat(price),
                quantity: 1
            });
        }
        renderCart();
    }

    function updateQuantity(id, delta) {
        cart = cart.map(item => {
            if (item.unique_id === id) {
                const newQty = item.quantity + delta;
                return newQty > 0 ? { ...item, quantity: newQty } : item;
            }
            return item;
        });
        renderCart();
    }

    function removeFromCart(id) {
        cart = cart.filter(item => item.unique_id !== id);
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartItemsContainer');
        const countBadge = document.getElementById('cartItemCount');
        const checkoutBtn = document.getElementById('checkoutBtn');

        const totalItems = cart.reduce((sum, i) => sum + i.quantity, 0);
        countBadge.innerText = `${totalItems} Items`;

        if (cart.length === 0) {
            container.innerHTML = `
                <div class="h-full flex flex-col justify-center items-center text-center p-6 opacity-70">
                    <svg class="w-10 h-10 text-slate-300 dark:text-slate-600 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 8l8-4.2L20 8v8l-8 4.2L4 16V8z" stroke-linejoin="round" /><path d="M4 8l8 4 8-4M12 12v8.2" stroke-linejoin="round" /></svg>
                    <p class="text-slate-500 font-medium text-sm">Cart is empty</p>
                    <p class="text-slate-400 text-xs mt-1">Select an item from the menu.</p>
                </div>
            `;
            checkoutBtn.disabled = true;
        } else {
            container.innerHTML = cart.map(item => `
                <div class="p-4 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors group">
                    <div class="flex justify-between items-start mb-2.5">
                        <div class="pr-4">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white leading-tight">${esc(item.item_name)}</p>
                            <p class="text-xs text-slate-500 mt-0.5">${esc(item.service_name)}</p>
                        </div>
                        <button type="button" onclick="removeFromCart('${item.unique_id}')" class="text-slate-400 hover:text-red-600 transition-colors p-1">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </button>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center border border-slate-200 dark:border-slate-600 rounded-sm overflow-hidden bg-white dark:bg-slate-900">
                            <button type="button" onclick="updateQuantity('${item.unique_id}', -1)" class="w-7 h-7 flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 12h14" stroke-linecap="round" /></svg>
                            </button>
                            <span class="w-8 text-center text-sm font-medium text-slate-900 dark:text-white tabular-nums border-x border-slate-200 dark:border-slate-600">${item.quantity}</span>
                            <button type="button" onclick="updateQuantity('${item.unique_id}', 1)" class="w-7 h-7 flex items-center justify-center text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 5v14M5 12h14" stroke-linecap="round" /></svg>
                            </button>
                        </div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white tabular-nums">
                            KES ${(item.price * item.quantity).toLocaleString()}
                        </p>
                    </div>
                </div>
            `).join('');
            checkoutBtn.disabled = false;
        }

        renderTotals();
    }

    // --- Customer Lookup ---
    let lookupSeq = 0;
    async function handlePhoneSearch(phone) {
        state.customerPhone = phone;
        const spinner = document.getElementById('searchSpinner');
        const refContainer = document.getElementById('referralCodeContainer');
        const seq = ++lookupSeq; // ignore stale responses while typing

        if (phone.length >= 10) {
            spinner.classList.remove('hidden');
            try {
                const res = await fetch(`/api/staff/customers/lookup?phone=${encodeURIComponent(phone)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken()
                    },
                    credentials: 'same-origin'
                });
                const data = await res.json();
                if (seq !== lookupSeq) return;

                if (data.exists) {
                    state.customerData = data;
                    document.getElementById('customerName').value = data.name;
                    refContainer.classList.add('hidden');
                } else {
                    state.customerData = null;
                    refContainer.classList.remove('hidden');
                }
            } catch (e) {
                console.error(e);
            } finally {
                if (seq === lookupSeq) spinner.classList.add('hidden');
            }
        } else {
            state.customerData = null;
            refContainer.classList.add('hidden');
            spinner.classList.add('hidden');
        }
        renderTotals();
    }

    // --- Toggles ---
    const SEG_ACTIVE = 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm border-slate-200 dark:border-slate-600'.split(' ');
    const SEG_INACTIVE = 'text-slate-500 hover:text-slate-700 dark:text-slate-400 border-transparent'.split(' ');

    function setSegment(buttons, activeKey) {
        Object.keys(buttons).forEach(key => {
            const el = buttons[key];
            if (key === activeKey) {
                el.classList.add(...SEG_ACTIVE); el.classList.remove(...SEG_INACTIVE);
            } else {
                el.classList.add(...SEG_INACTIVE); el.classList.remove(...SEG_ACTIVE);
            }
        });
    }

    function setDeliveryMethod(method) {
        state.deliveryMethod = method;
        document.getElementById('collectionLabel').innerText = method === 'pickup' ? 'Expected Collection' : 'Expected Delivery';
        setSegment({
            pickup: document.getElementById('btnDelPickup'),
            delivery: document.getElementById('btnDelDelivery')
        }, method);
    }

    function setPaymentStatus(status) {
        state.paymentStatus = status;
        setSegment({
            paid: document.getElementById('btnStatPaid'),
            unpaid: document.getElementById('btnStatUnpaid')
        }, status);
    }

    function setPaymentMethod(method) {
        state.paymentMethod = method;
        setSegment({
            mpesa: document.getElementById('btnPayMpesa'),
            cash: document.getElementById('btnPayCash'),
            card: document.getElementById('btnPayCard')
        }, method);
    }

    function toggleLoyalty() {
        state.useLoyaltyBalance = !state.useLoyaltyBalance;
        renderTotals();
    }

    // --- Totals Logic ---
    function renderTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const loyaltyPts = state.customerData ? Number(state.customerData.loyalty_balance || 0) : 0;
        const maxDiscount = loyaltyPts * 0.40;
        const activeDiscount = (state.useLoyaltyBalance && state.customerData) ? Math.min(subtotal, maxDiscount) : 0;
        const total = Math.max(0, subtotal - activeDiscount);

        // Subtotal & Total
        document.getElementById('summarySubtotal').innerText = formatMoney(subtotal);
        document.getElementById('summaryTotal').innerText = formatMoney(total);

        // Loyalty Section UI
        const loyContainer = document.getElementById('loyaltyContainer');
        if (state.customerData && loyaltyPts > 0) {
            loyContainer.classList.remove('hidden');
            loyContainer.classList.add('flex');

            document.getElementById('loyaltyBalanceText').innerText = `Balance: ${loyaltyPts.toLocaleString()} pts (Worth KES ${maxDiscount.toLocaleString()})`;

            const checkbox = document.getElementById('loyaltyCheckbox');
            const title = document.getElementById('loyaltyTitleText');
            const appliedAmt = document.getElementById('loyaltyDiscountApplied');

            if (state.useLoyaltyBalance) {
                loyContainer.className = "mb-4 flex items-center justify-between p-3 rounded-sm border transition-colors cursor-pointer select-none bg-indigo-50 border-indigo-200 dark:bg-indigo-500/10 dark:border-indigo-500/30";
                checkbox.className = "w-4 h-4 rounded-sm flex items-center justify-center border bg-indigo-600 border-indigo-600 text-white";
                checkbox.innerHTML = '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>';
                title.className = "text-sm font-medium text-indigo-900 dark:text-indigo-300";
                appliedAmt.innerText = formatMoney(activeDiscount);
                appliedAmt.classList.remove('hidden');
            } else {
                loyContainer.className = "mb-4 flex items-center justify-between p-3 rounded-sm border transition-colors cursor-pointer select-none bg-white border-slate-200 dark:bg-slate-800 dark:border-slate-700";
                checkbox.className = "w-4 h-4 rounded-sm flex items-center justify-center border bg-white border-slate-300 dark:bg-slate-700 dark:border-slate-600";
                checkbox.innerHTML = '';
                title.className = "text-sm font-medium text-slate-700 dark:text-slate-300";
                appliedAmt.classList.add('hidden');
            }

            // Summary Discount Row
            if (state.useLoyaltyBalance && activeDiscount > 0) {
                document.getElementById('summaryDiscountRow').classList.remove('hidden');
                document.getElementById('summaryDiscountRow').classList.add('flex');
                document.getElementById('summaryDiscount').innerText = "-" + formatMoney(activeDiscount);
            } else {
                document.getElementById('summaryDiscountRow').classList.add('hidden');
                document.getElementById('summaryDiscountRow').classList.remove('flex');
            }
        } else {
            loyContainer.classList.add('hidden');
            loyContainer.classList.remove('flex');
            document.getElementById('summaryDiscountRow').classList.add('hidden');
            document.getElementById('summaryDiscountRow').classList.remove('flex');
        }
    }

    // --- Order Submission ---
    async function handleSubmitOrder(e) {
        e.preventDefault();
        if (cart.length === 0) return showToast('error', 'Cart is empty!');

        const btnText = document.getElementById('checkoutBtnText');
        const checkoutBtn = document.getElementById('checkoutBtn');

        btnText.innerText = 'Processing...';
        checkoutBtn.disabled = true;

        try {
            const payload = {
                customer_name: document.getElementById('customerName').value,
                customer_phone: document.getElementById('customerPhone').value,
                payment_method: state.paymentMethod,
                payment_status: state.paymentStatus,
                delivery_method: state.deliveryMethod,
                use_loyalty_balance: state.useLoyaltyBalance,
                friend_referral_code: document.getElementById('friendReferralCode').value,
                collection_time: document.getElementById('collectionTime').value,
                items: cart.map(item => ({
                    pricing_rule_id: item.rule_id,
                    quantity: item.quantity,
                    price: item.price
                }))
            };

            const response = await fetch('/api/staff/pos/orders', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken()
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });

            let data = {};
            try { data = await response.json(); } catch (_) { /* server returned a non-JSON page */ }

            if (!response.ok) {
                let msg = data.message || `Server error (${response.status})`;
                if (data.errors) msg += '\n' + Object.values(data.errors).flat().join('\n');
                if (data.error) msg += '\n' + data.error;   // real exception text (only sent when APP_DEBUG=true)
                throw new Error(msg);
            }

            // Render Receipt Modal
            showReceiptModal(data.order);

            // Reset state
            cart = [];
            document.getElementById('orderForm').reset();
            document.getElementById('referralCodeContainer').classList.add('hidden');
            state.customerData = null;
            state.useLoyaltyBalance = false;
            setDeliveryMethod('pickup');
            setPaymentStatus('paid');
            setPaymentMethod('mpesa');

            const resetDate = new Date();
            resetDate.setHours(resetDate.getHours() + 48);
            document.getElementById('collectionTime').value = resetDate.toISOString().slice(0, 16);

            renderCart();

        } catch (err) {
            showToast('error', `Error: ${err.message}`);
        } finally {
            btnText.innerText = 'Checkout';
            checkoutBtn.disabled = cart.length === 0;
        }
    }

    // =====================================================================
    // THERMAL RECEIPT
    // The receipt is its own small HTML document rendered in an iframe. The
    // modal shows it as a preview and the Print button prints that same
    // iframe, so nothing from the admin layout (menus, header) is printed and
    // the paper size is controlled by the receipt, not the page.
    // =====================================================================
    let currentReceiptOrder = null;
    let paperWidth = 58;          // 58 or 80 (mm)
    let autoPrint = false;

    try {
        const savedPaper = parseInt(localStorage.getItem('pos_paper_width'), 10);
        if (savedPaper === 58 || savedPaper === 80) paperWidth = savedPaper;
        autoPrint = localStorage.getItem('pos_auto_print') === '1';
    } catch (_) { /* storage unavailable */ }

    const PAPER = {
        // contentMm = printable width (paper minus the printer's unprintable edges)
        58: { contentMm: 48, fontPx: 11, titlePx: 19, totalPx: 17, barcodeH: 44 },
        80: { contentMm: 72, fontPx: 13, titlePx: 24, totalPx: 20, barcodeH: 54 }
    };

    const money = n => Number(n || 0).toLocaleString('en-KE', { maximumFractionDigits: 2 });

    function fmtDateTime(d) {
        const dt = new Date(d);
        if (isNaN(dt)) return { date: '-', time: '' };
        return {
            date: dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }),
            time: dt.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', hour12: true }).toUpperCase()
        };
    }

    // Draws a Code128 barcode as an inline SVG string (scales to the paper width)
    function barcodeSvg(value, heightPx) {
        try {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            JsBarcode(svg, String(value), { format: 'CODE128', width: 2, height: 60, margin: 0, displayValue: false });
            const w = parseFloat(svg.getAttribute('width')) || 300;
            const h = parseFloat(svg.getAttribute('height')) || 60;
            svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
            svg.setAttribute('preserveAspectRatio', 'none');
            svg.setAttribute('shape-rendering', 'crispEdges');
            svg.removeAttribute('width');
            svg.removeAttribute('height');
            svg.setAttribute('style', `width:100%;height:${heightPx}px;display:block`);
            return svg.outerHTML;
        } catch (err) {
            console.error('Barcode failed', err);
            return '';
        }
    }

    function buildReceiptDocument(order, width) {
        const p = PAPER[width];
        const isDelivery = order.delivery_method === 'delivery';
        const isPaid = order.payment_status === 'paid';
        const created = fmtDateTime(order.created_at);
        const expected = new Date(order.collection_time);
        const expectedDate = isNaN(expected) ? '-' : expected.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
        const expectedTime = isNaN(expected) ? '' : expected.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', hour12: true }).toUpperCase();

        const total = Number(order.total_amount || 0);
        const discount = Number(order.discount || 0);
        const subtotal = total + discount;
        const items = order.items || [];
        const itemCount = items.reduce((s, i) => s + Number(i.quantity || 0), 0);
        const barcodeValue = order.tracking_barcode || order.order_number;

        const itemsHtml = items.map(item => `
            <div class="item">
                <div class="item-name">${esc(item.pricing_rule?.item_name || 'Service Item')}</div>
                <div class="row">
                    <span>${esc(item.quantity)} x ${money(item.unit_price)}</span>
                    <span class="b">${money(item.subtotal)}</span>
                </div>
            </div>`).join('');

        const refHtml = order.customer?.referral_code ? `
            <div class="box center">
                <div class="small caps">Refer a friend</div>
                <div class="b" style="font-size:${p.fontPx + 2}px;letter-spacing:2px">${esc(order.customer.referral_code)}</div>
                <div class="small">Share your code &amp; earn rewards</div>
            </div>` : '';

        const contactLines = [BUSINESS.address, BUSINESS.phone ? 'Tel: ' + BUSINESS.phone : '']
            .filter(Boolean).map(l => `<div class="small">${esc(l)}</div>`).join('');

        return `<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt ${esc(order.order_number)}</title>
<style id="pageStyle">@page { size: ${width}mm auto; margin: 0; }</style>
<style>
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; background: #fff; color: #000; }
    body {
        width: ${width}mm;
        padding: 3mm ${(width - p.contentMm) / 2}mm 10mm;
        font-family: "Courier New", "DejaVu Sans Mono", ui-monospace, monospace;
        font-size: ${p.fontPx}px;
        line-height: 1.35;
        font-weight: 600;
    }
    @media screen { body { zoom: ${width === 58 ? 1.15 : 1.0}; } }
    .center { text-align: center; }
    .b { font-weight: 800; }
    .caps { text-transform: uppercase; letter-spacing: 1px; }
    .small { font-size: ${p.fontPx - 2}px; font-weight: 600; }
    .row { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
    .row > span:first-child { min-width: 0; }
    .brand { font-size: ${p.titlePx}px; font-weight: 900; letter-spacing: 3px; line-height: 1.1; }
    .tagline { font-size: ${p.fontPx - 2}px; letter-spacing: 2px; text-transform: uppercase; margin-top: 2px; }
    .dash { border: 0; border-top: 1px dashed #000; margin: 7px 0; }
    .solid { border: 0; border-top: 2px solid #000; margin: 7px 0; }
    .title { text-align: center; font-weight: 900; letter-spacing: 3px; text-transform: uppercase; margin: 2px 0 6px; }
    .label { display: inline-block; min-width: ${width === 58 ? 7 : 8}ch; text-transform: uppercase; font-size: ${p.fontPx - 2}px; font-weight: 600; }
    .meta > div { margin-bottom: 1px; word-break: break-word; }
    .thead { text-transform: uppercase; font-size: ${p.fontPx - 2}px; font-weight: 800; letter-spacing: 1px; }
    .item { margin: 5px 0; }
    .item-name { font-weight: 800; word-break: break-word; }
    .total-box { border: 2px solid #000; padding: 4px 6px; margin: 7px 0; }
    .total-box .row { align-items: center; }
    .total-label { font-weight: 900; letter-spacing: 2px; text-transform: uppercase; }
    .total-amt { font-size: ${p.totalPx}px; font-weight: 900; }
    .badge { display: inline-block; border: 1.5px solid #000; padding: 0 5px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
    .badge.inv { background: #000; color: #fff; }
    .box { border: 1px solid #000; padding: 4px 6px; margin: 7px 0; }
    .barcode-wrap { margin: 8px 0 3px; padding: 0 2mm; }
    .foot { margin-top: 8px; }
    .cut { height: 6mm; }
</style></head>
<body>

    <div class="center">
        <div class="brand">${esc(BUSINESS.name)}</div>
        <div class="tagline">${esc(BUSINESS.tagline)}</div>
        <div style="margin-top:4px">${contactLines}</div>
    </div>

    <hr class="solid">
    <div class="title">Sales Receipt</div>

    <div class="meta">
        <div class="row"><span class="label">Receipt</span><span class="b">${esc(order.order_number)}</span></div>
        <div class="row"><span class="label">Date</span><span>${esc(created.date)}</span></div>
        <div class="row"><span class="label">Time</span><span>${esc(created.time)}</span></div>
    </div>

    <hr class="dash">

    <div class="meta">
        <div><span class="label">Client</span><span class="b">${esc(order.customer?.name || 'Walk-in')}</span></div>
        <div><span class="label">Phone</span><span>${esc(order.customer?.phone || '-')}</span></div>
        <div><span class="label">Method</span><span class="b caps">${isDelivery ? 'Delivery' : 'Pickup'}</span></div>
    </div>

    <hr class="solid">

    <div class="row thead"><span>Item / Qty x Price</span><span>Amount</span></div>
    <hr class="dash" style="margin:4px 0">
    ${itemsHtml || '<div class="center small">No items</div>'}
    <hr class="dash">
    <div class="row small"><span>Total items</span><span class="b">${itemCount}</span></div>

    <div style="margin-top:6px">
        <div class="row"><span>Subtotal</span><span>${money(subtotal)}</span></div>
        ${discount > 0 ? `<div class="row"><span>Loyalty discount</span><span>- ${money(discount)}</span></div>` : ''}
    </div>

    <div class="total-box">
        <div class="row">
            <span class="total-label">Total</span>
            <span class="total-amt">KES ${money(total)}</span>
        </div>
    </div>

    <div class="row" style="align-items:center">
        <span class="label" style="min-width:0">Payment</span>
        ${isPaid
            ? `<span class="badge">PAID &middot; ${esc(String(order.payment_method || '').toUpperCase())}</span>`
            : `<span class="badge inv">UNPAID</span>`}
    </div>
    ${!isPaid ? `
    <div class="box center" style="border-width:2px">
        <div class="small caps">Balance due</div>
        <div class="b" style="font-size:${p.totalPx}px">KES ${money(total)}</div>
        <div class="small">Payable on ${isDelivery ? 'delivery' : 'collection'}</div>
    </div>` : ''}

    <hr class="solid">

    <div class="center">
        <div class="small caps">${isDelivery ? 'Expected delivery' : 'Expected pickup'}</div>
        <div class="b" style="font-size:${p.fontPx + 2}px">${esc(expectedDate)}</div>
        <div class="b">${esc(expectedTime)}</div>
    </div>

    <hr class="dash">

    <div class="center small caps">Scan at ${isDelivery ? 'dispatch' : 'pickup'}</div>
    <div class="barcode-wrap">${barcodeSvg(barcodeValue, p.barcodeH)}</div>
    <div class="center small" style="letter-spacing:1px">${esc(barcodeValue)}</div>

    ${refHtml}

    <hr class="dash">
    <div class="center foot">
        <div class="b">${esc(BUSINESS.footerNote)}</div>
        <div class="small" style="margin-top:3px">${esc(BUSINESS.pickupNote)}</div>
        <div class="small" style="margin-top:6px">Printed ${esc(fmtDateTime(new Date()).date)} ${esc(fmtDateTime(new Date()).time)}</div>
    </div>
    <div class="cut"></div>

</body></html>`;
    }

    function renderReceiptFrame() {
        if (!currentReceiptOrder) return;
        const frame = document.getElementById('receiptFrame');
        const width = paperWidth;
        const p = PAPER[width];

        // Preview width mirrors the real paper width (scaled up a little for readability)
        const previewPx = Math.round(width * 3.78 * (width === 58 ? 1.15 : 1.0));
        frame.style.width = previewPx + 'px';
        frame.style.height = '400px';

        frame.onload = () => {
            try {
                const doc = frame.contentDocument;
                if (!doc || !doc.body) return;
                const contentPx = doc.documentElement.scrollHeight;
                frame.style.height = (contentPx + 4) + 'px';

                // Tell the printer the exact page height so no blank paper is fed
                const zoom = width === 58 ? 1.15 : 1.0;
                const heightMm = Math.ceil((contentPx / zoom) * 25.4 / 96) + 2;
                const style = doc.getElementById('pageStyle');
                if (style) style.textContent = `@page { size: ${width}mm ${heightMm}mm; margin: 0; }`;
            } catch (e) { console.error(e); }
        };
        frame.srcdoc = buildReceiptDocument(currentReceiptOrder, width);
    }

    function updatePaperButtons() {
        setSegment({
            58: document.getElementById('paper58'),
            80: document.getElementById('paper80')
        }, String(paperWidth));
    }

    function setPaperWidth(mm) {
        paperWidth = mm;
        try { localStorage.setItem('pos_paper_width', String(mm)); } catch (_) {}
        updatePaperButtons();
        renderReceiptFrame();
    }

    function setAutoPrint(on) {
        autoPrint = !!on;
        try { localStorage.setItem('pos_auto_print', on ? '1' : '0'); } catch (_) {}
    }

    function printReceipt() {
        const frame = document.getElementById('receiptFrame');
        try {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        } catch (e) {
            console.error(e);
            showToast('error', 'Could not open the print dialog. Check your printer or print service.');
        }
    }

    function showReceiptModal(order) {
        currentReceiptOrder = order;
        document.getElementById('autoPrintToggle').checked = autoPrint;
        updatePaperButtons();

        const modal = document.getElementById('receiptModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const frame = document.getElementById('receiptFrame');
        const previousOnload = null;
        renderReceiptFrame();

        if (autoPrint) {
            // Wait for the receipt (and barcode) to finish rendering, then print
            const original = frame.onload;
            frame.onload = () => {
                if (original) original();
                setTimeout(printReceipt, 250);
            };
        }
    }

    function closeReceiptModal() {
        const modal = document.getElementById('receiptModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('receiptFrame').srcdoc = '';
        currentReceiptOrder = null;
    }

    // Draw the empty-cart state on first load
    renderCart();
    updatePaperButtons();
</script>

</x-layouts.admin>