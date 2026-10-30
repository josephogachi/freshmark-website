<x-layouts.app title="Schedule Pickup | FreshMark Dry Cleaners">

@php
    $customer = auth('customer')->user();
    abort_unless($customer, 401);

    $services = collect([]);
    try {
        $services = \Illuminate\Support\Facades\DB::table('service_types')->get();

        // Support either column name for the pricing rule -> service link (checked once)
        $ruleKey = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') ? 'service_type_id' : 'service_id';

        foreach ($services as $service) {
            $service->pricing_rules = \Illuminate\Support\Facades\DB::table('pricing_rules')
                ->where($ruleKey, $service->id)
                ->get();
        }
    } catch (\Throwable $e) {
        \Log::error('New order page load failed: ' . $e->getMessage());
    }

    $loyaltyPoints = (float) ($customer->loyalty_balance ?? 0);
    $isVerified = !empty($customer->email_verified_at) || empty($customer->email);

    // Pickup-zone rule. Turn off with PICKUP_GEOFENCE=false in .env (testing only).
    $geofence = (bool) config('freshmark.pickup_geofence', true);
    $maxRadiusKm = 15;

    /* ---- Look and feel: same palette as the homepage ---- */
    $card       = 'bg-white border border-[#DDEFF6] rounded-[3px] shadow-[0_18px_38px_-30px_rgba(11,141,181,0.55)]';
    $label      = 'block text-[11px] font-semibold uppercase tracking-[0.14em] text-[#0B7A9E] mb-2';
    $field      = 'w-full border border-[#14163F]/15 bg-white rounded-[3px] px-3 py-2.5 text-sm text-[#14163F] outline-none focus:border-[#0EA5C6] focus:ring-1 focus:ring-[#0EA5C6] transition-colors placeholder:text-[#14163F]/35';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-11 px-5 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';

    $bubbles = [[8, 22, 15, 0, 0], [22, 12, 12, 5, 1], [40, 40, 20, 2, 0], [58, 16, 13, 7, 1], [76, 32, 18, 1, 0], [92, 14, 11, 4, 1]];
    $wave = fn (string $fill) =>
        '<div class="fm-wave-wrap" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';
@endphp

<style>
    .fm-bubble {
        position: absolute; bottom: -80px; border-radius: 9999px; pointer-events: none;
        background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.95), rgba(255,255,255,.4) 20%, rgba(125,211,252,.16) 58%, rgba(14,165,198,.26));
        border: 1px solid rgba(255,255,255,.8);
        box-shadow: inset 0 -6px 12px rgba(14,165,198,.16);
        animation: fmRise var(--dur, 16s) ease-in-out infinite;
        will-change: transform;
    }
    @keyframes fmRise {
        0%   { transform: translate3d(0, 0, 0) scale(.7); opacity: 0; }
        10%  { opacity: .95; }
        50%  { transform: translate3d(14px, calc(var(--rise, -420px) * .5), 0) scale(1); }
        90%  { opacity: .6; }
        100% { transform: translate3d(-8px, var(--rise, -420px), 0) scale(1.05); opacity: 0; }
    }
    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(24px, 4vw, 44px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }

    /* Item rows: water rises on hover, like the homepage service cards */
    .fm-row { position: relative; overflow: hidden; }
    .fm-row .fm-fill {
        position: absolute; inset: 0; z-index: 0; pointer-events: none;
        background: linear-gradient(to top, #CDEEF7, #EAF8FC);
        transform: translateY(101%); transition: transform .45s cubic-bezier(.3, .7, .2, 1);
    }
    .fm-row:hover .fm-fill, .fm-row:focus-visible .fm-fill { transform: translateY(0); }

    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-row .fm-fill { transition: none; }
    }
</style>

<div class="w-full min-h-screen bg-[#F4FBFD] text-[#14163F] antialiased pb-16" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    <!-- ================= HEADER BAND ================= -->
    <header class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-[#F4FBFD] pt-24 sm:pt-28 pb-16 sm:pb-20">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -420px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
            <div>
                <h1 class="font-extrabold tracking-[-0.03em] leading-[1.06] text-[#14163F]" style="font-size: clamp(1.8rem, 6vw, 3rem);">
                    Schedule a <span class="text-[#0B8DB5]">pickup</span>
                </h1>
                <p class="mt-2 text-base text-[#14163F]/65">Choose your garments, set a time, and we'll collect them.</p>
            </div>
            <a href="/dashboard" class="{{ $btnGhost }} self-start sm:self-auto">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12" stroke-linecap="round" stroke-linejoin="round" /><polyline points="12 19 5 12 12 5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Back to dashboard
            </a>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#F4FBFD') !!}</div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 space-y-6">

        @unless ($geofence)
            <div class="flex items-center gap-2 border border-amber-200 bg-amber-50 rounded-[3px] px-4 py-2.5 text-sm text-amber-800">
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                <span><strong class="font-semibold">Testing mode:</strong> orders are accepted from any location. Set <code class="font-mono text-xs">PICKUP_GEOFENCE=true</code> in .env to restore the pickup zone.</span>
            </div>
        @endunless

        @unless ($isVerified)
            <div class="border border-amber-200 bg-amber-50 rounded-[3px] px-4 py-3 text-sm text-amber-800">
                Please verify your email address before requesting a pickup. You can resend the link from your <a href="/dashboard" class="underline underline-offset-2 font-semibold">dashboard</a>.
            </div>
        @endunless

        <!-- Location status -->
        <div id="locationPill" class="{{ $card }} flex items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-3 min-w-0">
                <span id="locationDot" class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                <span id="locationStatusText" class="text-sm text-[#14163F]/75 truncate">Detecting your location...</span>
            </div>
            <button type="button" id="retryLocationBtn" onclick="detectLocation()" class="hidden text-xs font-semibold text-[#0B8DB5] hover:underline shrink-0">Try again</button>
        </div>

        <!-- ================= ORDER INTERFACE ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- Service menu -->
            <div class="lg:col-span-2 space-y-4">
                @forelse ($services as $service)
                    <section class="{{ $card }} overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-[#DDEFF6] bg-[#E6F7FC]">
                            <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">{{ $service->name }}</h2>
                        </div>

                        <ul class="divide-y divide-[#DDEFF6]">
                            @forelse ($service->pricing_rules as $rule)
                                <li>
                                    <button
                                        type="button"
                                        data-rule-id="{{ $rule->id }}"
                                        data-name="{{ $rule->item_name }}"
                                        data-price="{{ $rule->price }}"
                                        onclick="addToCart(this)"
                                        class="fm-row w-full flex items-center justify-between gap-4 px-5 py-3.5 text-left outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0EA5C6] group"
                                    >
                                        <span class="fm-fill"></span>
                                        <div class="relative z-10">
                                            <p class="text-sm font-semibold text-[#14163F]">{{ $rule->item_name }}</p>
                                            <p class="text-xs text-[#0B7A9E] font-semibold mt-0.5 tabular-nums">KES {{ number_format($rule->price) }}</p>
                                        </div>
                                        <span class="relative z-10 w-8 h-8 rounded-[3px] bg-[#14163F] text-white flex items-center justify-center group-hover:bg-[#0B8DB5] transition-colors shrink-0">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </span>
                                    </button>
                                </li>
                            @empty
                                <li class="px-5 py-4 text-sm text-[#14163F]/55">No items available for this service yet.</li>
                            @endforelse
                        </ul>
                    </section>
                @empty
                    <div class="{{ $card }} p-10 text-center text-sm text-[#14163F]/55">No services are available right now. Please check back soon.</div>
                @endforelse
            </div>

            <!-- Bag & checkout -->
            <aside class="{{ $card }} p-5 sm:p-6 lg:sticky lg:top-28 border-t-2 border-t-[#0EA5C6]/60">
                <div class="flex items-center justify-between pb-4 border-b border-[#DDEFF6]">
                    <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Your bag</h2>
                    <span class="text-xs font-semibold text-[#0B7A9E] bg-[#E6F7FC] px-2.5 py-1 rounded-[2px]"><span id="cartCount">0</span> items</span>
                </div>

                <div id="cartContainer" class="py-4 max-h-64 overflow-y-auto">
                    <p id="cartEmptyState" class="text-sm text-[#14163F]/55 text-center py-8">Your bag is empty. Add items from the list.</p>
                    <ul id="cartItemsList" class="hidden divide-y divide-[#DDEFF6]"></ul>
                </div>

                <form id="orderForm" class="space-y-4 pt-4 border-t border-[#DDEFF6]" novalidate>
                    @csrf

                    @if ($loyaltyPoints > 0)
                        <label class="flex items-start gap-3 border border-[#BFE6F2] bg-[#F4FBFD] rounded-[3px] p-3 cursor-pointer">
                            <input type="checkbox" id="loyaltyToggle" onchange="updateCartUI()" class="mt-0.5 w-4 h-4 rounded-[2px] border-[#14163F]/30 text-[#0B8DB5] focus:ring-[#0EA5C6]" />
                            <span>
                                <span class="block text-sm font-semibold text-[#14163F]">Use loyalty points</span>
                                <span class="block text-xs text-[#14163F]/60 mt-0.5 tabular-nums">{{ number_format($loyaltyPoints) }} pts &middot; save up to KES {{ number_format($loyaltyPoints * 0.40, 2) }}</span>
                            </span>
                        </label>
                    @endif

                    <fieldset class="space-y-2">
                        <legend class="{{ $label }}">Payment</legend>

                        <label class="flex items-start gap-3 border border-[#0EA5C6] bg-[#E6F7FC] rounded-[3px] p-3 cursor-pointer">
                            <input type="radio" name="payment_method" value="pay_on_delivery" checked class="mt-0.5 w-4 h-4 text-[#0B8DB5] focus:ring-[#0EA5C6]" />
                            <span>
                                <span class="block text-sm font-semibold text-[#14163F]">Pay on delivery / pickup</span>
                                <span class="block text-xs text-[#14163F]/60 mt-0.5">Pay our rider or the store when your items are handed over (cash, M-Pesa or card).</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 border border-[#14163F]/12 rounded-[3px] p-3 opacity-60 cursor-not-allowed">
                            <input type="radio" name="payment_method" value="mpesa_online" disabled class="mt-0.5 w-4 h-4" />
                            <span>
                                <span class="block text-sm font-semibold text-[#14163F]">Pay now with M-Pesa <span class="text-[10px] uppercase tracking-wider text-[#14163F]/45 ml-1">Coming soon</span></span>
                            </span>
                        </label>
                    </fieldset>

                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between text-[#14163F]/60">
                            <dt>Subtotal</dt>
                            <dd id="uiSubtotal" class="tabular-nums text-[#14163F]">KES 0</dd>
                        </div>
                        <div id="uiDiscountRow" class="hidden justify-between text-emerald-600">
                            <dt>Loyalty discount</dt>
                            <dd id="uiDiscountAmount" class="tabular-nums">- KES 0.00</dd>
                        </div>
                        <div class="flex justify-between items-baseline pt-3 mt-1 border-t border-[#DDEFF6] text-[#14163F]">
                            <dt class="font-bold">Total</dt>
                            <dd id="uiTotal" class="tabular-nums text-xl font-extrabold tracking-tight">KES 0.00</dd>
                        </div>
                    </dl>

                    <p id="orderError" role="alert" class="hidden text-sm text-red-600 border border-red-200 bg-red-50 rounded-[3px] px-3 py-2"></p>

                    <div>
                        <label for="pickupTime" class="{{ $label }}">Pickup time</label>
                        <input type="datetime-local" id="pickupTime" required class="{{ $field }}" />
                    </div>

                    <div>
                        <label for="pickupAddress" class="{{ $label }}">Pickup address / room</label>
                        <input type="text" id="pickupAddress" required maxlength="255" placeholder="e.g. Room 302, or home address" class="{{ $field }}" />
                    </div>

                    <button
                        type="submit"
                        id="submitBtn"
                        disabled
                        class="w-full h-12 bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold rounded-[3px] transition flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg id="submitSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span id="submitBtnText">Request pickup</span>
                    </button>

                    <p id="outOfZoneWarning" class="hidden text-xs text-center text-red-600">Pickup is unavailable: you're outside our delivery radius.</p>
                </form>
            </aside>
        </div>
    </main>

    <!-- ================= MODALS ================= -->

    <!-- Out of zone -->
    <div id="outOfZoneModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-[#14163F]/70 p-4">
        <div class="bg-white rounded-[3px] shadow-2xl w-full max-w-sm p-6 text-center">
            <h2 class="text-lg font-extrabold tracking-tight text-[#14163F]">Outside our service area</h2>
            <p class="text-sm text-[#14163F]/65 mt-2 leading-relaxed">
                We offer pickup and delivery within <strong class="text-[#14163F]">{{ $maxRadiusKm }}km</strong> of Kitengela Town. Your current location is outside this area, but you're always welcome to drop your garments at our store.
            </p>
            <button type="button" onclick="closeModal('outOfZoneModal')" class="mt-6 w-full h-11 bg-[#14163F] hover:bg-[#0B8DB5] text-white text-sm font-semibold rounded-[3px] transition-colors">Understood</button>
        </div>
    </div>

    <!-- Success -->
    <div id="successModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-[#14163F]/70 p-4">
        <div class="bg-white rounded-[3px] shadow-2xl w-full max-w-sm p-6 text-center">
            <div class="w-11 h-11 mx-auto rounded-full bg-[#E6F7FC] text-[#0B8DB5] flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
            <h2 class="text-lg font-extrabold tracking-tight text-[#14163F] mt-4">Pickup requested</h2>
            <p class="text-sm text-[#14163F]/65 mt-2 leading-relaxed">
                Your order has been placed. Our team will collect your items at the time and address you gave.
            </p>
            <a href="/dashboard" class="mt-6 flex items-center justify-center w-full h-11 bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold rounded-[3px] transition">Track my order</a>
        </div>
    </div>
</div>

<script>
    // ---------- Config ----------
    const STORE_LAT = -1.5818;
    const STORE_LNG = 36.9614;
    const MAX_RADIUS_KM = @json($maxRadiusKm);
    const LOYALTY_BALANCE = @json($loyaltyPoints);
    const CAN_ORDER = @json($isVerified);
    // false = testing mode (PICKUP_GEOFENCE=false in .env): location never blocks an order
    const GEOFENCE = @json($geofence);

    // ---------- State ----------
    let cart = [];
    let isWithinZone = null;   // null = not checked yet / unavailable
    let userLat = null;
    let userLng = null;
    let submitting = false;

    // ---------- Helpers ----------
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    const csrf = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_token"]')?.value
        || '';

    function openModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal('outOfZoneModal');
    });

    function showError(message) {
        const box = document.getElementById('orderError');
        box.textContent = message;
        box.classList.remove('hidden');
    }
    function clearError() {
        document.getElementById('orderError').classList.add('hidden');
    }

    // Earliest selectable pickup time = now (local)
    (function setMinPickup() {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        document.getElementById('pickupTime').min = now.toISOString().slice(0, 16);
    })();

    // Pre-fill from the homepage booking bar (?date=...&address=...)
    (function prefillFromHomepage() {
        const q = new URLSearchParams(window.location.search);
        const date = q.get('date');
        const address = q.get('address');
        if (date && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(date)) {
            document.getElementById('pickupTime').value = date.slice(0, 16);
        }
        if (address) {
            document.getElementById('pickupAddress').value = address.slice(0, 255);
        }
    })();

    // ---------- Distance (Haversine) ----------
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * (Math.PI / 180);
        const dLon = (lon2 - lon1) * (Math.PI / 180);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * (Math.PI / 180)) * Math.cos(lat2 * (Math.PI / 180)) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    // ---------- Location ----------
    function setLocationStatus(color, text, showRetry) {
        const colors = { green: 'bg-emerald-500', red: 'bg-red-500', amber: 'bg-amber-500' };
        document.getElementById('locationDot').className = 'w-2 h-2 rounded-full shrink-0 ' + colors[color];
        document.getElementById('locationStatusText').textContent = text;
        document.getElementById('retryLocationBtn').classList.toggle('hidden', !showRetry);
    }

    function detectLocation() {
        isWithinZone = null;
        userLat = null;
        userLng = null;
        setLocationStatus('amber', 'Detecting your location...', false);
        document.getElementById('outOfZoneWarning').classList.add('hidden');
        updateCartUI();

        if (!('geolocation' in navigator)) {
            setLocationStatus(GEOFENCE ? 'red' : 'amber',
                GEOFENCE ? 'Location is not supported on this device.' : 'Location is not supported here. Testing mode: you can still order.',
                false);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                userLat = position.coords.latitude;
                userLng = position.coords.longitude;
                const distance = calculateDistance(STORE_LAT, STORE_LNG, userLat, userLng);
                const km = distance.toFixed(1);

                if (distance <= MAX_RADIUS_KM) {
                    isWithinZone = true;
                    setLocationStatus('green', 'Location verified: you are inside our service area.', false);
                } else {
                    isWithinZone = false;
                    if (GEOFENCE) {
                        setLocationStatus('red', 'You are outside our ' + MAX_RADIUS_KM + 'km pickup radius.', true);
                        document.getElementById('outOfZoneWarning').classList.remove('hidden');
                        openModal('outOfZoneModal');
                    } else {
                        setLocationStatus('amber', 'Outside the ' + MAX_RADIUS_KM + 'km zone (' + km + ' km). Allowed in testing mode.', true);
                    }
                }
                updateCartUI();
            },
            () => {
                isWithinZone = null;
                if (GEOFENCE) {
                    setLocationStatus('red', 'Location access is off. Enable it in your browser to verify your pickup area.', true);
                } else {
                    setLocationStatus('amber', 'Location is off. Testing mode: you can still order.', true);
                }
                updateCartUI();
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    // ---------- Cart ----------
    window.addToCart = function (btn) {
        const ruleId = Number(btn.dataset.ruleId);
        const existing = cart.find(i => i.rule_id === ruleId);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                uid: Math.random().toString(36).substring(2, 11),
                rule_id: ruleId,
                item_name: btn.dataset.name,
                price: parseFloat(btn.dataset.price),
                quantity: 1
            });
        }
        clearError();
        updateCartUI();
    };

    window.changeQty = function (uid, delta) {
        const item = cart.find(i => i.uid === uid);
        if (!item) return;
        item.quantity += delta;
        if (item.quantity <= 0) cart = cart.filter(i => i.uid !== uid);
        updateCartUI();
    };

    window.removeFromCart = function (uid) {
        cart = cart.filter(i => i.uid !== uid);
        updateCartUI();
    };

    window.updateCartUI = function () {
        const list = document.getElementById('cartItemsList');
        const empty = document.getElementById('cartEmptyState');
        const submitBtn = document.getElementById('submitBtn');
        const toggle = document.getElementById('loyaltyToggle');

        let totalQty = 0;
        let subtotal = 0;
        let html = '';

        cart.forEach(item => {
            totalQty += item.quantity;
            subtotal += item.price * item.quantity;

            html += `
            <li class="py-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#14163F] truncate">${esc(item.item_name)}</p>
                    <div class="flex items-center gap-2 mt-1.5">
                        <div class="flex items-center border border-[#14163F]/20 rounded-[3px] overflow-hidden">
                            <button type="button" onclick="changeQty('${item.uid}', -1)" aria-label="Decrease quantity" class="w-6 h-6 flex items-center justify-center text-[#14163F]/60 hover:bg-[#E6F7FC]">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14" stroke-linecap="round" /></svg>
                            </button>
                            <span class="w-7 text-center text-xs font-semibold tabular-nums">${item.quantity}</span>
                            <button type="button" onclick="changeQty('${item.uid}', 1)" aria-label="Increase quantity" class="w-6 h-6 flex items-center justify-center text-[#14163F]/60 hover:bg-[#E6F7FC]">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14" stroke-linecap="round" /></svg>
                            </button>
                        </div>
                        <span class="text-xs text-[#0B7A9E] font-semibold tabular-nums">KES ${(item.price * item.quantity).toLocaleString()}</span>
                    </div>
                </div>
                <button type="button" onclick="removeFromCart('${item.uid}')" aria-label="Remove item" class="text-[#14163F]/35 hover:text-red-500 p-1">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </li>`;
        });

        document.getElementById('cartCount').textContent = totalQty;
        list.innerHTML = html;
        empty.classList.toggle('hidden', cart.length > 0);
        list.classList.toggle('hidden', cart.length === 0);

        // Only the pickup zone rule is switched off in testing mode; the other checks stay
        const blockedByZone = GEOFENCE && isWithinZone === false;
        submitBtn.disabled = submitting || !CAN_ORDER || cart.length === 0 || blockedByZone;

        // Totals
        const useLoyalty = toggle ? toggle.checked : false;
        const discount = useLoyalty ? Math.min(subtotal, LOYALTY_BALANCE * 0.40) : 0;
        const finalTotal = Math.max(0, subtotal - discount);

        document.getElementById('uiSubtotal').textContent = 'KES ' + subtotal.toLocaleString();

        const discountRow = document.getElementById('uiDiscountRow');
        if (discount > 0) {
            discountRow.classList.remove('hidden');
            discountRow.classList.add('flex');
            document.getElementById('uiDiscountAmount').textContent =
                '- KES ' + discount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } else {
            discountRow.classList.add('hidden');
            discountRow.classList.remove('flex');
        }

        document.getElementById('uiTotal').textContent =
            'KES ' + finalTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    // ---------- Submit ----------
    document.getElementById('orderForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        if (submitting) return;
        clearError();

        if (!CAN_ORDER) {
            showError('Please verify your email address before requesting a pickup.');
            return;
        }
        if (cart.length === 0) {
            showError('Please add at least one item to your bag.');
            return;
        }
        if (GEOFENCE) {
            if (isWithinZone === false) {
                openModal('outOfZoneModal');
                return;
            }
            if (userLat === null || userLng === null) {
                showError('We could not verify your location. Enable location access and press "Try again" above.');
                return;
            }
        }

        const pickupTime = document.getElementById('pickupTime').value;
        const pickupAddress = document.getElementById('pickupAddress').value.trim();

        if (!pickupTime || !pickupAddress) {
            showError('Please choose a pickup time and enter your pickup address.');
            return;
        }
        if (new Date(pickupTime).getTime() < Date.now() - 60000) {
            showError('Please choose a pickup time in the future.');
            return;
        }

        const submitBtn = document.getElementById('submitBtn');
        const spinner = document.getElementById('submitSpinner');
        const btnText = document.getElementById('submitBtnText');
        const toggle = document.getElementById('loyaltyToggle');

        submitting = true;
        submitBtn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.textContent = 'Submitting...';

        const payload = {
            collection_time: pickupTime,
            delivery_address: pickupAddress,
            payment_method: document.querySelector('input[name="payment_method"]:checked')?.value || 'pay_on_delivery',
            use_loyalty_points: toggle ? toggle.checked : false,
            items: cart.map(i => ({
                pricing_rule_id: i.rule_id,
                quantity: i.quantity,
                price: i.price
            }))
        };
        // Only send coordinates when we actually have them
        if (userLat !== null && userLng !== null) {
            payload.latitude = userLat;
            payload.longitude = userLng;
        }

        try {
            const response = await fetch('/api/customer/orders', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf()
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });

            let result = {};
            try { result = await response.json(); } catch (_) { /* non-JSON response */ }

            if (response.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (!response.ok) {
                const firstFieldError = result.errors ? Object.values(result.errors).flat()[0] : null;
                const message = response.status === 419
                    ? 'Your session expired. Please refresh the page and try again.'
                    : (firstFieldError || result.message || 'Failed to submit your order.');
                throw new Error(message);
            }

            // Clear the bag so the same order can't be sent twice
            cart = [];
            document.getElementById('pickupAddress').value = '';
            openModal('successModal');
        } catch (err) {
            showError(err.message);
        } finally {
            submitting = false;
            spinner.classList.add('hidden');
            btnText.textContent = 'Request pickup';
            updateCartUI();
        }
    });

    // ---------- Init ----------
    updateCartUI();
    detectLocation();

    // Pre-tick loyalty redemption when arriving from the dashboard (?redeem=true)
    if (new URLSearchParams(window.location.search).get('redeem') === 'true') {
        const toggle = document.getElementById('loyaltyToggle');
        if (toggle) {
            toggle.checked = true;
            updateCartUI();
        }
    }
</script>

</x-layouts.app>