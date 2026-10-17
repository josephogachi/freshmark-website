<x-layouts.app title="Schedule Pickup | FreshMark Dry Cleaners">

@php
    // Fetch active services and their associated pricing rules
    $services = \Illuminate\Support\Facades\DB::table('service_types')->get();
    
    foreach($services as $service) {$service->pricing_rules = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') 
            ? \Illuminate\Support\Facades\DB::table('pricing_rules')->where('service_type_id', $service->id)->get() : \Illuminate\Support\Facades\DB::table('pricing_rules')->where('service_id',$service->id)->get();
    }

    $customer = auth('sanctum')->user() ?? (object)['loyalty_balance' => 0];
    $loyaltyPoints = (float)($customer->loyalty_balance ?? 0);
@endphp

<div class="w-full font-sans text-slate-800 bg-[#F4F6F8] min-h-screen pt-24 sm:pt-28 pb-16">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 w-full space-y-6">
        
        <!-- =========================================
             1. PREMIUM PAGE HEADER
        ========================================= -->
        <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/60 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 relative overflow-hidden">
            <div class="absolute top-0 right-0 -mt-16 -mr-16 w-64 h-64 bg-gradient-to-br from-indigo-50 to-orange-50 rounded-full blur-3xl opacity-60 pointer-events-none"></div>
            <div class="relative z-10">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#1A1C4B] tracking-tight mb-1.5">
                    Schedule Pickup
                </h1>
                <p class="text-[13px] text-slate-500 font-medium">
                    Select your garments, set a collection time, and we'll handle the rest.
                </p>
            </div>
            <a href="/customer/orders" class="relative z-10 bg-white hover:bg-slate-50 border border-slate-200 text-slate-600 font-bold px-5 py-2.5 rounded-xl text-sm transition-all shadow-sm hover:shadow-md hover:-translate-y-0.5 flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="12 19 5 12 12 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Back to Dashboard
            </a>
        </div>

        <!-- Location Status Pill -->
        <div id="locationPill" class="p-4 rounded-2xl border text-[13px] font-bold flex items-center gap-3 transition-colors shadow-sm bg-amber-50/80 text-amber-800 border-amber-200/60">
            <div id="locationIconBox" class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 bg-amber-100 text-amber-600">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="12" cy="10" r="3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <span id="locationStatusText">Detecting location...</span>
        </div>

        <!-- =========================================
             2. MAIN ORDER INTERFACE (GRID)
        ========================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Service Menu (Left 2 Columns) -->
            <div class="lg:col-span-2 space-y-6">
                @foreach($services as$service)
                    <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/60">
                        <div class="flex items-center gap-3 mb-6 border-b border-slate-100 pb-4">
                            <div class="w-2.5 h-2.5 rounded-full bg-[#f97316] shadow-sm"></div>
                            <h3 class="text-lg font-bold text-[#1A1C4B] tracking-tight">{{ $service->name }}</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($service->pricing_rules as$rule)
                                <button 
                                    type="button"
                                    onclick="addToCart({{ $rule->id }}, '{{ addslashes($rule->item_name) }}', {{$rule->price }})"
                                    class="p-4 text-left border border-slate-100 hover:border-orange-200 bg-slate-50/50 hover:bg-orange-50/30 rounded-xl transition-all shadow-sm hover:shadow-md group flex justify-between items-center"
                                >
                                    <div>
                                        <p class="text-[13px] font-bold text-slate-700 group-hover:text-[#1A1C4B] transition-colors">{{ $rule->item_name }}</p>
                                        <p class="text-[11px] text-slate-500 font-medium mt-1 tabular-nums">KES {{ number_format($rule->price) }}</p>
                                    </div>
                                    <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 group-hover:bg-[#f97316] group-hover:border-[#f97316] group-hover:text-white text-slate-400 flex items-center justify-center font-bold transition-colors shrink-0 ml-3 shadow-sm">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Cart & Checkout Form (Right Sidebar) -->
            <div class="w-full">
                <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/60 sticky top-28">
                    <h2 class="text-base font-bold text-[#1A1C4B] mb-5 flex items-center gap-2.5 border-b border-slate-100 pb-4">
                        <svg class="w-5 h-5 text-[#f97316]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Your Bag (<span id="cartCount">0</span>)
                    </h2>
                    
                    <div id="cartContainer" class="space-y-3 max-h-64 overflow-y-auto mb-6 pr-2 custom-scrollbar">
                        <!-- Empty State -->
                        <div id="cartEmptyState" class="text-center py-10 bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                            <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <p class="text-[13px] text-slate-600 font-bold">Your bag is empty</p>
                            <p class="text-[11px] text-slate-400 mt-1 font-medium">Select items from the catalog.</p>
                        </div>
                        
                        <!-- Dynamic Cart Items injected here -->
                        <div id="cartItemsList" class="hidden space-y-3"></div>
                    </div>

                    <!-- Loyalty Redemption Section -->
                    @if($loyaltyPoints > 0)
                        <div class="mb-6 p-4 bg-gradient-to-br from-orange-50 to-orange-100/40 border border-orange-200/60 rounded-xl shadow-inner">
                            <div class="flex items-center gap-2 text-orange-800 mb-2.5">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="12" cy="8" r="7" />
                                    <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="text-[13px] font-bold tracking-tight">Loyalty Points ({{ number_format($loyaltyPoints) }} available)</span>
                            </div>
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <div class="relative flex items-center">
                                    <input type="checkbox" id="loyaltyToggle" onchange="updateCartUI()" class="peer sr-only" />
                                    <div class="w-10 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-[#f97316]/30 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#f97316]"></div>
                                </div>
                                <span class="text-[11px] text-slate-700 font-bold">
                                    Redeem & Save KES {{ number_format($loyaltyPoints * 0.40, 2) }}
                                </span>
                            </label>
                        </div>
                    @endif

                    <form id="orderForm" class="space-y-5 pt-5 border-t border-slate-100">
                        @csrf
                        <div class="space-y-2 bg-slate-50 p-4 rounded-xl border border-slate-100 shadow-sm">
                            <div class="flex justify-between items-center text-[13px] text-slate-500 font-medium">
                                <span>Subtotal</span>
                                <span class="tabular-nums font-bold text-slate-700" id="uiSubtotal">KES 0</span>
                            </div>
                            <div id="uiDiscountRow" class="hidden flex justify-between items-center text-[13px] text-emerald-600 font-bold">
                                <span>Loyalty Discount</span>
                                <span class="tabular-nums" id="uiDiscountAmount">KES 0.00</span>
                            </div>
                            <div class="flex justify-between items-center pt-3 mt-1 border-t border-slate-200 font-bold text-[#1A1C4B]">
                                <span class="text-[11px] uppercase tracking-widest text-slate-500">Total Due</span>
                                <span class="text-lg tabular-nums tracking-tight" id="uiTotal">KES 0.00</span>
                            </div>
                        </div>

                        <div id="orderError" class="hidden bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold p-3.5 rounded-xl shadow-inner"></div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2">Pickup Time</label>
                            <input 
                                type="datetime-local" 
                                id="pickupTime"
                                required 
                                class="w-full border border-slate-200 bg-white rounded-xl px-4 py-3 text-[13px] font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm placeholder:text-slate-400"
                            />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2">Pickup Address / Room</label>
                            <input 
                                type="text" 
                                id="pickupAddress"
                                required
                                placeholder="e.g. Room 302 or Home Address"
                                class="w-full border border-slate-200 bg-white rounded-xl px-4 py-3 text-[13px] font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm placeholder:text-slate-400"
                            />
                        </div>

                        <button 
                            type="submit" 
                            id="submitBtn"
                            disabled
                            class="w-full bg-[#f97316] hover:bg-[#ea580c] text-white font-bold py-3.5 rounded-xl text-[13px] uppercase tracking-widest transition-all shadow-md shadow-orange-500/20 hover:shadow-orange-500/30 hover:-translate-y-0.5 flex items-center justify-center gap-2 disabled:opacity-70 disabled:hover:translate-y-0 mt-4"
                        >
                            <svg id="submitSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span id="submitBtnText">Request Pickup</span>
                        </button>
                        
                        <p id="outOfZoneWarning" class="hidden text-[11px] text-center text-rose-600 font-bold mt-3">
                            Orders disabled: Outside delivery radius.
                        </p>
                    </form>
                </div>
            </div>

        </div>
    </main>

    <!-- =========================================
         3. PROFESSIONAL MODALS
    ========================================= -->

    <!-- Out of Zone Modal -->
    <div id="outOfZoneModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 transition-opacity">
        <div class="bg-white rounded-3xl max-w-sm w-full p-8 shadow-2xl border border-slate-200 text-center relative overflow-hidden transform scale-95 transition-transform">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-rose-500"></div>
            <div class="w-16 h-16 bg-rose-50 text-rose-500 border-4 border-white shadow-sm rounded-full flex items-center justify-center mx-auto mb-5 -mt-2">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke-linecap="round" stroke-linejoin="round" />
                    <line x1="12" y1="9" x2="12" y2="13" stroke-linecap="round" stroke-linejoin="round" />
                    <line x1="12" y1="17" x2="12.01" y2="17" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-[#1A1C4B] mb-2 tracking-tight">Outside Service Area</h2>
            <p class="text-[13px] text-slate-500 mb-8 font-medium leading-relaxed">
                We currently only offer pickup and delivery services within a <strong>15km radius</strong> of Kitengela Town. Your current location is outside this zone. You are still welcome to drop off your garments at our store!
            </p>
            <button onclick="document.getElementById('outOfZoneModal').classList.add('hidden')" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3.5 rounded-xl text-xs uppercase tracking-widest transition-colors">
                Okay, Understood
            </button>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 transition-opacity">
        <div class="bg-white rounded-3xl max-w-sm w-full p-8 shadow-2xl border border-slate-200 text-center relative overflow-hidden transform scale-95 transition-transform">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-emerald-500"></div>
            <div class="w-16 h-16 bg-emerald-50 text-emerald-500 border-4 border-white shadow-sm rounded-full flex items-center justify-center mx-auto mb-5 -mt-2">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="22 4 12 14.01 9 11.01" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-[#1A1C4B] mb-2 tracking-tight">Pickup Requested!</h2>
            <p class="text-[13px] text-slate-500 mb-8 font-medium leading-relaxed">
                Your order has been placed successfully. Our dispatch team will collect your items from your specified location shortly.
            </p>
            <a href="/customer/orders" class="block w-full bg-[#1A1C4B] hover:bg-[#25286a] text-white font-bold py-3.5 rounded-xl text-xs uppercase tracking-widest shadow-md hover:shadow-lg transition-all hover:-translate-y-0.5">
                Track My Order
            </a>
        </div>
    </div>
</div>

<!-- =========================================
     VANILLA JS CONTROLLER
========================================= -->
<script>
    // Config
    const STORE_LAT = -1.5818;
    const STORE_LNG = 36.9614;
    const MAX_RADIUS_KM = 15;
    const LOYALTY_BALANCE = {{ $loyaltyPoints }};
    
    // State
    let cart = [];
    let isWithinZone = null;
    let userLat = null;
    let userLng = null;

    // Haversine Distance Formula
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371; 
        const dLat = (lat2 - lat1) * (Math.PI / 180);
        const dLon = (lon2 - lon1) * (Math.PI / 180);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * (Math.PI / 180)) * Math.cos(lat2 * (Math.PI / 180)) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    // Initialize Geolocation
    if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                userLat = position.coords.latitude;
                userLng = position.coords.longitude;
                const distance = calculateDistance(STORE_LAT, STORE_LNG, userLat, userLng);
                
                const pill = document.getElementById('locationPill');
                const iconBox = document.getElementById('locationIconBox');
                const text = document.getElementById('locationStatusText');
                
                if (distance <= MAX_RADIUS_KM) {
                    isWithinZone = true;
                    pill.className = 'p-4 rounded-2xl border text-[13px] font-bold flex items-center gap-3 transition-colors shadow-sm bg-emerald-50/80 text-emerald-800 border-emerald-200/60';
                    iconBox.className = 'w-8 h-8 rounded-full flex items-center justify-center shrink-0 bg-emerald-100 text-emerald-600';
                    text.innerText = 'Location verified within service zone.';
                } else {
                    isWithinZone = false;
                    pill.className = 'p-4 rounded-2xl border text-[13px] font-bold flex items-center gap-3 transition-colors shadow-sm bg-rose-50/80 text-rose-800 border-rose-200/60';
                    iconBox.className = 'w-8 h-8 rounded-full flex items-center justify-center shrink-0 bg-rose-100 text-rose-600';
                    text.innerText = `You are outside our ${MAX_RADIUS_KM}km pickup radius.`;
                    
                    document.getElementById('outOfZoneModal').classList.remove('hidden');
                    document.getElementById('outOfZoneModal').firstElementChild.classList.remove('scale-95');
                    document.getElementById('outOfZoneWarning').classList.remove('hidden');
                }
                updateCartUI();
            },
            (error) => {
                isWithinZone = false;
                document.getElementById('locationStatusText').innerText = 'Please enable location access to verify radius.';
                updateCartUI();
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    // Cart Logic
    window.addToCart = function(ruleId, itemName, price) {
        const existing = cart.find(i => i.rule_id === ruleId);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                unique_id: Math.random().toString(36).substring(2, 11),
                rule_id: ruleId,
                item_name: itemName,
                price: parseFloat(price),
                quantity: 1
            });
        }
        updateCartUI();
    };

    window.removeFromCart = function(uniqueId) {
        cart = cart.filter(item => item.unique_id !== uniqueId);
        updateCartUI();
    };

    window.updateCartUI = function() {
        const list = document.getElementById('cartItemsList');
        const empty = document.getElementById('cartEmptyState');
        const count = document.getElementById('cartCount');
        const submitBtn = document.getElementById('submitBtn');
        const toggle = document.getElementById('loyaltyToggle');
        
        let totalQty = 0;
        let subtotal = 0;
        let html = '';

        cart.forEach(item => {
            totalQty += item.quantity;
            subtotal += (item.price * item.quantity);
            
            html += `
            <div class="flex justify-between items-center bg-slate-50/80 p-3.5 rounded-xl border border-slate-100 group hover:border-slate-200 transition-colors">
                <div>
                    <p class="text-[13px] font-bold text-[#1A1C4B]">
                        ${item.item_name} <span class="text-[#f97316] ml-1 bg-orange-100 px-1.5 py-0.5 rounded-md text-[10px]">x${item.quantity}</span>
                    </p>
                    <p class="text-[11px] text-slate-500 font-medium tabular-nums mt-1">KES ${(item.price * item.quantity).toLocaleString()}</p>
                </div>
                <button type="button" onclick="removeFromCart('${item.unique_id}')" class="text-slate-400 hover:text-rose-500 p-2 rounded-lg hover:bg-rose-50 transition-colors" title="Remove Item">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>`;
        });

        count.innerText = totalQty;
        list.innerHTML = html;

        if (cart.length > 0) {
            empty.classList.add('hidden');
            list.classList.remove('hidden');
            submitBtn.disabled = isWithinZone === false; // Only enable if not explicitly out of zone
        } else {
            empty.classList.remove('hidden');
            list.classList.add('hidden');
            submitBtn.disabled = true;
        }

        // Totals Calculation
        const useLoyalty = toggle ? toggle.checked : false;
        const discount = useLoyalty ? Math.min(subtotal, LOYALTY_BALANCE * 0.40) : 0;
        const finalTotal = Math.max(0, subtotal - discount);

        document.getElementById('uiSubtotal').innerText = `KES ${subtotal.toLocaleString()}`;
        
        const uiDiscRow = document.getElementById('uiDiscountRow');
        if (discount > 0) {
            uiDiscRow.classList.remove('hidden');
            document.getElementById('uiDiscountAmount').innerText = `KES ${discount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        } else {
            uiDiscRow.classList.add('hidden');
        }

        document.getElementById('uiTotal').innerText = `KES ${finalTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    };

    // Form Submission
    document.getElementById('orderForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const errorBox = document.getElementById('orderError');
        errorBox.classList.add('hidden');

        if (cart.length === 0) {
            errorBox.innerText = 'Please add at least one item to your bag.';
            errorBox.classList.remove('hidden');
            return;
        }

        if (userLat === null || userLng === null || isWithinZone === false) {
            document.getElementById('outOfZoneModal').classList.remove('hidden');
            document.getElementById('outOfZoneModal').firstElementChild.classList.remove('scale-95');
            return;
        }

        const submitBtn = document.getElementById('submitBtn');
        const spinner = document.getElementById('submitSpinner');
        const btnText = document.getElementById('submitBtnText');
        const toggle = document.getElementById('loyaltyToggle');

        submitBtn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.innerText = 'Submitting...';

        const payload = {
            collection_time: document.getElementById('pickupTime').value,
            delivery_address: document.getElementById('pickupAddress').value,
            latitude: userLat,
            longitude: userLng,
            use_loyalty_points: toggle ? toggle.checked : false,
            items: cart.map(i => ({
                pricing_rule_id: i.rule_id,
                quantity: i.quantity,
                price: i.price
            }))
        };

        try {
            // Note: Update this endpoint if your actual backend route differs
            const response = await fetch('/api/customer/orders', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                    // If you use sanctum cookie authentication, tokens are handled automatically.
                    // If using local storage tokens, uncomment below:
                    // 'Authorization': `Bearer ${localStorage.getItem('auth_token')}`
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (!response.ok) throw new Error(result.message || 'Failed to submit order.');

            document.getElementById('successModal').classList.remove('hidden');
            document.getElementById('successModal').firstElementChild.classList.remove('scale-95');
        } catch (err) {
            errorBox.innerText = err.message;
            errorBox.classList.remove('hidden');
            submitBtn.disabled = false;
        } finally {
            spinner.classList.add('hidden');
            btnText.innerText = 'Request Pickup';
        }
    });

    // Auto-check URL parameter for loyalty redemption
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('redeem') === 'true') {
        const toggle = document.getElementById('loyaltyToggle');
        if(toggle) {
            toggle.checked = true;
            updateCartUI();
        }
    }
</script>

</x-layouts.app>