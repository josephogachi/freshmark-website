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

<!-- JSBarcode for the receipt modal -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

{{-- Toast host (unified notification toast) --}}
<div id="toastHost" class="print:hidden"></div>

<div class="w-full flex flex-col lg:flex-row gap-5 lg:h-[calc(100vh-7rem)] print:hidden font-sans pb-12 lg:pb-0 bg-[#F4F5F7] dark:bg-slate-900">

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

<!-- ================= RECEIPT MODAL ================= -->
<style type="text/css" media="print">
    @page {
        size: 58mm auto;
        margin: 0mm;
    }
</style>

<div id="receiptModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in print:static print:bg-transparent print:p-0 print:block">
    <div class="bg-white shadow-xl rounded-md border border-slate-200 overflow-hidden text-slate-900 w-80 print:shadow-none print:w-[58mm] print:m-0 print:p-0 print:border-none print:rounded-none font-mono flex flex-col max-h-[90vh]">

        <div class="p-6 print:p-2 overflow-y-auto flex-1 custom-scrollbar">
            <div class="text-center border-b border-dashed border-slate-300 pb-4 mb-4">
                <h2 class="text-xl print:text-lg font-bold uppercase tracking-widest">FRESHMARK</h2>
                <p class="text-[10px] print:text-[9px] mt-1 font-medium uppercase tracking-widest text-slate-500">Dry Cleaners &amp; Laundry</p>
                <p id="receiptOrderNum" class="text-xs print:text-[10px] mt-3 font-semibold bg-slate-100 p-1.5 rounded-sm print:rounded-none print:bg-transparent"></p>
                <p id="receiptOrderDate" class="text-[10px] print:text-[9px] text-slate-500 mt-2"></p>
            </div>

            <div class="mb-4 text-xs print:text-[10px] border-b border-dashed border-slate-300 pb-4 space-y-1">
                <p><span class="font-semibold text-slate-500 uppercase tracking-wider text-[10px] inline-block w-14">Client:</span> <span id="receiptCustomerName"></span></p>
                <p><span class="font-semibold text-slate-500 uppercase tracking-wider text-[10px] inline-block w-14">Phone:</span> <span id="receiptCustomerPhone"></span></p>
                <p class="mt-1 pt-1"><span class="font-semibold text-slate-500 uppercase tracking-wider text-[10px] inline-block w-14">Method:</span> <span id="receiptDeliveryMethod" class="font-bold uppercase"></span></p>
                <p id="receiptRefCodeContainer" class="hidden mt-2 p-1.5 border border-slate-200 text-center font-semibold text-[10px] uppercase rounded-sm"></p>
            </div>

            <div class="border-b border-solid border-slate-800 pb-3 mb-3">
                <div class="flex justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2">
                    <span>Item</span>
                    <span>Amt</span>
                </div>
                <div id="receiptItemsContainer"></div>
            </div>

            <div class="border-b border-dashed border-slate-300 pb-4 mb-4 text-xs print:text-[10px]">
                <div class="flex justify-between mb-1.5">
                    <span class="font-semibold text-slate-500 uppercase">Subtotal:</span>
                    <span id="receiptSubtotal" class="font-semibold"></span>
                </div>
                <div id="receiptDiscountRow" class="hidden justify-between mb-1.5">
                    <span class="font-semibold text-slate-500 uppercase">Discount:</span>
                    <span id="receiptDiscount" class="font-semibold"></span>
                </div>
                <div class="flex justify-between items-end mt-3 bg-slate-50 print:bg-transparent p-2 border border-slate-200 print:border-none rounded-sm print:p-0">
                    <span class="font-bold uppercase tracking-widest text-sm">Total:</span>
                    <span id="receiptTotal" class="text-xl print:text-base font-bold tabular-nums"></span>
                </div>

                <div class="flex justify-between items-end mt-3 px-1">
                    <span class="font-semibold text-slate-500 uppercase text-[10px]">Status:</span>
                    <span id="receiptPaymentStatus" class="font-semibold uppercase text-[10px] border px-2 py-0.5 rounded-sm print:border-none print:p-0"></span>
                </div>

                <div id="receiptBalanceRow" class="hidden justify-between items-end mt-2 px-1 bg-slate-100 print:bg-transparent p-1">
                    <span class="font-bold text-slate-700 print:text-black uppercase text-[10px]">Balance Due:</span>
                    <span id="receiptBalanceDue" class="font-bold uppercase text-[11px]"></span>
                </div>
            </div>

            <div class="text-center bg-slate-50 print:bg-transparent border border-slate-200 print:border-slate-800 p-3 mb-5 rounded-sm print:rounded-none">
                <p id="receiptExpectedLabel" class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1"></p>
                <p id="receiptExpectedTime" class="text-[13px] print:text-[11px] font-bold"></p>
            </div>

            <div class="flex flex-col items-center justify-center">
                <p id="receiptScanLabel" class="text-[10px] font-semibold uppercase tracking-widest text-slate-500 mb-2"></p>
                <div class="scale-75 print:scale-50 origin-top bg-white p-2 border border-slate-200 print:border-none rounded-sm">
                    <svg id="receiptBarcode"></svg>
                </div>
            </div>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200 flex gap-3 print:hidden relative z-10">
            <button type="button" onclick="closeReceiptModal()" class="flex-1 py-2.5 rounded-sm font-medium text-slate-600 bg-white border border-slate-300 hover:bg-slate-100 transition-colors">Close</button>
            <button type="button" onclick="window.print()" class="flex-1 py-2.5 rounded-sm font-medium text-white bg-slate-900 hover:bg-slate-800 transition-colors flex items-center justify-center gap-2">
                Print
            </button>
        </div>
    </div>
</div>

<script>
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

    // --- Receipt Modal Logic ---
    function showReceiptModal(order) {
        document.getElementById('receiptOrderNum').innerText = `Order: ${order.order_number}`;
        document.getElementById('receiptOrderDate').innerText = new Date(order.created_at).toLocaleString();

        document.getElementById('receiptCustomerName').innerText = order.customer?.name || 'Walk-in';
        document.getElementById('receiptCustomerPhone').innerText = order.customer?.phone || '-';
        document.getElementById('receiptDeliveryMethod').innerText = order.delivery_method;

        if (order.customer?.referral_code) {
            document.getElementById('receiptRefCodeContainer').innerText = `Ref Code: ${order.customer.referral_code}`;
            document.getElementById('receiptRefCodeContainer').classList.remove('hidden');
        } else {
            document.getElementById('receiptRefCodeContainer').classList.add('hidden');
        }

        // Items
        const itemsHtml = (order.items || []).map(item => `
            <div class="flex justify-between items-start text-xs print:text-[10px] mb-2 leading-tight">
                <div class="pr-2">
                    <p class="font-semibold">${esc(item.pricing_rule?.item_name || 'Service Item')}</p>
                    <p class="text-[10px] text-slate-500">x${esc(item.quantity)} @ ${Number(item.unit_price).toLocaleString()}</p>
                </div>
                <p class="font-semibold">${Number(item.subtotal).toLocaleString()}</p>
            </div>
        `).join('');
        document.getElementById('receiptItemsContainer').innerHTML = itemsHtml;

        const subtotal = Number(order.total_amount) + Number(order.discount);
        document.getElementById('receiptSubtotal').innerText = subtotal.toLocaleString();

        if (Number(order.discount) > 0) {
            document.getElementById('receiptDiscountRow').classList.remove('hidden');
            document.getElementById('receiptDiscountRow').classList.add('flex');
            document.getElementById('receiptDiscount').innerText = Number(order.discount).toLocaleString();
        } else {
            document.getElementById('receiptDiscountRow').classList.add('hidden');
            document.getElementById('receiptDiscountRow').classList.remove('flex');
        }

        document.getElementById('receiptTotal').innerText = `KES ${Number(order.total_amount).toLocaleString()}`;

        const statusEl = document.getElementById('receiptPaymentStatus');
        statusEl.innerText = `${order.payment_status} ${order.payment_status === 'paid' ? `(${order.payment_method})` : ''}`;
        statusEl.className = `font-semibold uppercase text-[10px] border px-2 py-0.5 rounded-sm print:border-none print:p-0 ${order.payment_status === 'paid' ? 'border-slate-800' : 'border-slate-400'}`;

        const balanceRow = document.getElementById('receiptBalanceRow');
        if (order.payment_status === 'unpaid') {
            balanceRow.classList.remove('hidden');
            balanceRow.classList.add('flex');
            document.getElementById('receiptBalanceDue').innerText = `KES ${Number(order.total_amount).toLocaleString()}`;
        } else {
            balanceRow.classList.add('hidden');
            balanceRow.classList.remove('flex');
        }

        document.getElementById('receiptExpectedLabel').innerText = `Expected ${order.delivery_method === 'delivery' ? 'Delivery' : 'Pickup'} On:`;
        document.getElementById('receiptExpectedTime').innerText = new Date(order.collection_time).toLocaleString([], { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });

        document.getElementById('receiptScanLabel').innerText = `Scan at ${order.delivery_method === 'delivery' ? 'Dispatch' : 'Pickup'}`;

        // Initialize Barcode
        JsBarcode("#receiptBarcode", order.tracking_barcode || order.order_number, {
            width: 2,
            height: 40,
            fontSize: 14,
            margin: 0,
            displayValue: true
        });

        const modal = document.getElementById('receiptModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeReceiptModal() {
        const modal = document.getElementById('receiptModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Draw the empty-cart state on first load
    renderCart();
</script>

</x-layouts.admin>