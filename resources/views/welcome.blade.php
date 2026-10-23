<x-layouts.app title="FreshMark Dry Cleaners | Laundry & Dry Cleaning in Kitengela">

@php
    /*
     |--------------------------------------------------------------------------
     | Settings (CMS). Works whether `settings` is a key/value table (key, value)
     | or a single row with one column per setting.
     |--------------------------------------------------------------------------
     */
    $cfgData = [];
    try {
        $cfgData = \Illuminate\Support\Facades\DB::table('settings')->pluck('value', 'key')->all();
    } catch (\Throwable $e) {
        try {
            $row = \Illuminate\Support\Facades\DB::table('settings')->first();
            $cfgData = $row ? (array) $row : [];
        } catch (\Throwable $e2) {
            $cfgData = [];
        }
    }
    $cfg = fn (string $key, $default = null) => (isset($cfgData[$key]) && $cfgData[$key] !== '') ? $cfgData[$key] : $default;

    // The CMS allows either hero heading to be left blank on purpose, so only fall back when the key is absent
    $heading1 = array_key_exists('hero_heading_1', $cfgData) ? trim((string) $cfgData['hero_heading_1']) : 'Pressed, folded,';
    $heading2 = array_key_exists('hero_heading_2', $cfgData) ? trim((string) $cfgData['hero_heading_2']) : 'at your door.';
    if ($heading1 === '' && $heading2 === '') {
        $heading1 = 'Pressed, folded,';
        $heading2 = 'at your door.';
    }
    $heroText = $cfg('hero_description', 'Dry cleaning, washing and ironing for Kitengela, collected from your door and tracked at every stage.');

    $phone      = (string) $cfg('contact_phone', '0729 998 509');
    $phoneDigits = preg_replace('/\D/', '', $phone);
    $phoneTel   = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;
    $email      = (string) $cfg('contact_email', $cfg('support_email', 'info@freshmarkdrycleaners.co.ke'));
    $businessName = (string) $cfg('business_name', 'FreshMark Dry Cleaners');

    $resolveUrl = function ($path) {
        if (! $path) return null;
        if (preg_match('#^(https?:)?//#', $path)) return $path;
        if (str_starts_with($path, '/')) return url($path);
        return asset('storage/' . ltrim($path, '/'));
    };

    // Promo popup (60 seconds after arrival, once per visit)
    $promoActive = $cfg('promo_banner_type') === 'active' && $cfg('promo_banner_image');
    $promoImage  = $promoActive ? $resolveUrl($cfg('promo_banner_image')) : null;
    $promoLink   = (string) $cfg('promo_banner_link', '/login');

    /*
     |--------------------------------------------------------------------------
     | Services (+ starting price from pricing rules)
     |--------------------------------------------------------------------------
     */
    $serviceRows = [];
    try {
        $ruleKey = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') ? 'service_type_id' : 'service_id';
        $minPrices = \Illuminate\Support\Facades\DB::table('pricing_rules')
            ->select($ruleKey, \Illuminate\Support\Facades\DB::raw('MIN(price) as min_price'))
            ->groupBy($ruleKey)
            ->pluck('min_price', $ruleKey);

        $serviceRows = \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->limit(6)->get()->map(fn ($s) => [
            'id'          => $s->id,
            'name'        => $s->name,
            'description' => $s->description ?? '',
            'image'       => $resolveUrl($s->image_url ?? $s->image_path ?? null),
            'turnaround'  => $s->turnaround_time ?? null,
            'from'        => isset($minPrices[$s->id]) ? (float) $minPrices[$s->id] : null,
        ])->all();
    } catch (\Throwable $e) {
        \Log::error('Homepage services load failed: ' . $e->getMessage());
    }

    if (count($serviceRows) === 0) {
        $serviceRows = [
            ['id' => null, 'name' => 'Dry cleaning',     'description' => 'Careful, professional cleaning for suits, dresses and delicate garments.', 'image' => null, 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Wash & fold',      'description' => 'Everyday laundry washed, dried and folded.',                               'image' => null, 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Ironing',          'description' => 'Crisp, sharp pressing for shirts, trousers and uniforms.',                  'image' => null, 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Duvets & bedding', 'description' => 'Large items cleaned and returned fresh.',                                   'image' => null, 'turnaround' => null, 'from' => null],
        ];
    }

    /*
     |--------------------------------------------------------------------------
     | Reviews (real ones only)
     |--------------------------------------------------------------------------
     */
    $ratingAvg = null;
    $ratingCount = 0;
    $testimonials = collect([]);
    try {
        $ratingCount = \Illuminate\Support\Facades\DB::table('reviews')->count();
        if ($ratingCount > 0) {
            $ratingAvg = round((float) \Illuminate\Support\Facades\DB::table('reviews')->avg('rating'), 1);
            $testimonials = \Illuminate\Support\Facades\DB::table('reviews')
                ->join('customers', 'customers.id', '=', 'reviews.customer_id')
                ->whereNotNull('reviews.comment')
                ->where('reviews.comment', '!=', '')
                ->where('reviews.rating', '>=', 4)
                ->orderByDesc('reviews.created_at')
                ->limit(3)
                ->select('reviews.rating', 'reviews.comment', 'customers.name')
                ->get();
        }
    } catch (\Throwable $e) {
        \Log::error('Homepage reviews load failed: ' . $e->getMessage());
    }

    // Is a customer signed in? (decides where the booking form sends them)
    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }

    $stats = [
        ['value' => 2,   'label' => 'Years in business'],
        ['value' => 500, 'label' => 'Customers served'],
        ['value' => 900, 'label' => 'Orders completed'],
    ];

    $stages = ['Received', 'Washing', 'Drying', 'Ironing', 'Ready'];

    $steps = [
        ['t' => 'Schedule',           'd' => 'Choose a time and your address. Sign in to confirm and you are done in under a minute.'],
        ['t' => 'We collect',         'd' => 'Our rider comes to your door in Kitengela at the time you picked.'],
        ['t' => 'We clean and press', 'd' => 'Dry cleaning, washing and ironing by our team, tracked at every stage.'],
        ['t' => 'Back at your door',  'd' => 'You get a message the moment it is ready. Collect with your barcode or have it delivered.'],
    ];

    $localBusiness = [
        '@context'    => 'https://schema.org',
        '@type'       => 'DryCleaningOrLaundry',
        'name'        => $businessName,
        'url'         => url('/'),
        'telephone'   => $phoneTel,
        'email'       => $email,
        'areaServed'  => 'Kitengela, Kenya',
        'address'     => ['@type' => 'PostalAddress', 'addressLocality' => 'Kitengela', 'addressCountry' => 'KE'],
    ];
@endphp

<script type="application/ld+json">{!! json_encode($localBusiness, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

<style>
    /* ---- Hang tag ---- */
    .fm-tag-shadow { filter: drop-shadow(0 28px 32px rgba(26, 28, 75, 0.22)); }
    .fm-tag { clip-path: polygon(11% 0, 89% 0, 100% 7%, 100% 100%, 0 100%, 0 7%); }
    @media (min-width: 1024px) {
        .fm-tag { transform-origin: 50% 30px; animation: fmSwing 7s ease-in-out infinite; }
        .fm-tag:focus-within { animation: none; transform: rotate(0deg); }
    }
    @keyframes fmSwing { 0%, 100% { transform: rotate(-1.3deg); } 50% { transform: rotate(1.3deg); } }

    /* ---- Tracked-stages strip (10s loop, 2s per stage) ---- */
    .fm-stage-dot   { background: rgba(26, 28, 75, 0.25); }
    .fm-stage-label { opacity: 0.45; }
    .fm-stage       { --i: 0; }
    .fm-stage-dot,
    .fm-stage-label { animation-duration: 10s; animation-iteration-count: infinite; animation-delay: calc(var(--i) * 2s); }
    .fm-stage-dot   { animation-name: fmDot; }
    .fm-stage-label { animation-name: fmLabel; }
    .fm-stages-fill { animation: fmFill 10s linear infinite; }

    @keyframes fmDot   { 0%, 19% { background: #f97316; transform: scale(1.6); } 20%, 100% { background: rgba(26, 28, 75, 0.25); transform: scale(1); } }
    @keyframes fmLabel { 0%, 19% { opacity: 1; } 20%, 100% { opacity: 0.45; } }
    @keyframes fmFill  { 0% { width: 0; opacity: 1; } 80% { width: 80%; opacity: 1; } 96% { width: 80%; opacity: 1; } 99% { width: 80%; opacity: 0; } 100% { width: 0; opacity: 0; } }

    @media (prefers-reduced-motion: reduce) {
        .fm-tag, .fm-stage-dot, .fm-stage-label, .fm-stages-fill { animation: none !important; }
        .fm-stage-label { opacity: 1; }
        .fm-stages-fill { display: none; }
    }
</style>

<div class="w-full overflow-x-clip text-[#1A1C4B]" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ================= PROMO POPUP (60s, once per visit) ================= --}}
    @if ($promoImage)
        <div x-data="promoModal()" x-cloak>
            <div x-show="show" style="display: none;" @keydown.escape.window="close()"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-[#1A1C4B]/80 p-4">
                <div class="relative w-full max-w-[480px] aspect-square bg-white shadow-2xl">
                    <button type="button" @click="close()" aria-label="Close promotion"
                        class="absolute top-3 right-3 z-10 w-9 h-9 bg-[#1A1C4B] text-white text-lg leading-none hover:bg-[#f97316] transition-colors">&times;</button>
                    <a href="{{ $promoLink }}" @click="close()" class="block w-full h-full">
                        <img src="{{ $promoImage }}" alt="Special promotion" class="w-full h-full object-cover">
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= 1. HERO ================= --}}
    <section class="relative bg-[#FAF8F5]">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 min-h-[calc(100svh-5rem)] flex flex-col">

            <div class="flex-1 grid lg:grid-cols-12 gap-16 lg:gap-8 items-center pt-14 pb-14 lg:pt-8 lg:pb-12">

                {{-- Statement --}}
                <div class="lg:col-span-7">
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">Dry cleaning &amp; laundry &middot; Kitengela</p>

                    <h1 class="mt-6 font-extrabold tracking-[-0.035em] leading-[0.96]" style="font-size: clamp(2.9rem, 7.4vw, 6.4rem);">
                        @if ($heading1 !== '')<span class="block">{{ $heading1 }}</span>@endif
                        @if ($heading2 !== '')<span class="block text-[#f97316]">{{ $heading2 }}</span>@endif
                    </h1>

                    <p class="mt-8 max-w-md text-lg leading-relaxed text-[#1A1C4B]/70">{{ $heroText }}</p>

                    <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-5">
                        <a href="#pickup" class="inline-flex items-center bg-[#f97316] hover:bg-[#ea580c] text-white font-bold text-[13px] uppercase tracking-[0.12em] px-7 py-4 transition-colors">
                            Schedule a pickup
                        </a>
                        <a href="tel:{{ $phoneTel }}" class="font-bold border-b-2 border-[#1A1C4B] hover:border-[#f97316] hover:text-[#f97316] transition-colors pb-0.5">
                            Call {{ $phone }}
                        </a>
                    </div>

                    @if ($ratingAvg)
                        <p class="mt-9 text-sm text-[#1A1C4B]/60">
                            <span class="font-bold text-[#1A1C4B]">{{ number_format($ratingAvg, 1) }} / 5</span>
                            from {{ number_format($ratingCount) }} customer {{ \Illuminate\Support\Str::plural('review', $ratingCount) }}
                        </p>
                    @endif
                </div>

                {{-- Hang tag: the pickup booking form --}}
                <div class="lg:col-span-5">
                    <div id="pickup" x-data="bookingWidget()" class="relative mx-auto w-full max-w-[420px] pt-24 scroll-mt-24">

                        {{-- string --}}
                        <div class="absolute left-1/2 top-0 -translate-x-1/2 w-[2px] h-[calc(6rem+30px)] bg-[#f97316] z-20 pointer-events-none"></div>

                        <div class="fm-tag-shadow">
                            <div class="fm-tag relative bg-[#1A1C4B] text-white px-7 sm:px-9 pt-14 pb-9">

                                {{-- grommet --}}
                                <span class="absolute left-1/2 top-[22px] -translate-x-1/2 w-4 h-4 rounded-full bg-[#FAF8F5] border-2 border-[#f97316] z-10"></span>

                                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">Pickup request</p>
                                <h2 class="mt-2 text-3xl font-extrabold tracking-tight leading-[1.05]">Tell us when<br>and where.</h2>

                                <div class="mt-6 border-t border-dashed border-white/25"></div>

                                <form @submit.prevent="submit()" novalidate class="mt-6 space-y-6">

                                    {{-- Location --}}
                                    <div>
                                        <span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-white/55">Location</span>
                                        <button type="button" @click="detect()" :disabled="locating"
                                            class="mt-1 w-full flex items-center justify-between gap-3 border-b border-white/30 hover:border-[#f97316] py-2.5 text-left text-sm transition-colors disabled:opacity-70">
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-2 h-2 rounded-full shrink-0" :class="dotClass"></span>
                                                <span class="truncate" :class="textClass" x-text="statusText"></span>
                                            </span>
                                            <span class="shrink-0 text-[11px] font-bold uppercase tracking-wider text-[#f97316]" x-text="distanceKm === null ? 'Detect' : 'Retry'"></span>
                                        </button>
                                        <p x-show="locationError" style="display: none;" x-text="locationError" class="mt-2 text-xs text-orange-200" role="alert"></p>
                                    </div>

                                    {{-- Time --}}
                                    <div>
                                        <label for="pickupTime" class="block text-[10px] font-bold uppercase tracking-[0.18em] text-white/55">Pickup time</label>
                                        <input id="pickupTime" type="datetime-local" x-model="pickupDate" :min="minDate" required
                                            class="mt-1 w-full bg-transparent border-0 border-b border-white/30 focus:border-[#f97316] focus:ring-0 outline-none py-2.5 text-sm text-white [color-scheme:dark] transition-colors">
                                    </div>

                                    {{-- Address --}}
                                    <div>
                                        <label for="pickupAddress" class="block text-[10px] font-bold uppercase tracking-[0.18em] text-white/55">Pickup address</label>
                                        <input id="pickupAddress" type="text" x-model="pickupAddress" maxlength="255" placeholder="Estate, house number, landmark" required
                                            class="mt-1 w-full bg-transparent border-0 border-b border-white/30 focus:border-[#f97316] focus:ring-0 outline-none py-2.5 text-sm text-white placeholder:text-white/35 transition-colors">
                                    </div>

                                    <p x-show="isOutOfZone" style="display: none;" class="text-sm leading-relaxed text-orange-200">
                                        We cannot collect from your location yet. You are welcome to drop your garments at our store.
                                    </p>
                                    <p x-show="formError" style="display: none;" x-text="formError" class="text-sm text-orange-200" role="alert"></p>

                                    <button type="submit" :disabled="!canSubmit"
                                        class="w-full py-4 text-[13px] font-bold uppercase tracking-[0.12em] transition-colors"
                                        :class="canSubmit ? 'bg-[#f97316] hover:bg-[#ea580c] text-white' : 'bg-white/10 text-white/40 cursor-not-allowed'"
                                        x-text="buttonText"></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tracked-stages strip --}}
            <div class="border-t border-[#1A1C4B]/15 pt-6 pb-8">
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 mb-6">
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#1A1C4B]/60">Every order, tracked</p>
                    <a href="/login" class="text-sm font-bold text-[#1A1C4B] hover:text-[#f97316] transition-colors">Follow yours in your dashboard &rarr;</a>
                </div>

                <ol class="relative grid grid-cols-5">
                    <div class="absolute top-[5px] left-[10%] right-[10%] h-px bg-[#1A1C4B]/20"></div>
                    <div class="fm-stages-fill absolute top-[5px] left-[10%] h-px bg-[#f97316]" style="width: 0;"></div>

                    @foreach ($stages as $i => $stage)
                        <li class="fm-stage relative flex flex-col items-center text-center" style="--i: {{ $i }};">
                            <span class="fm-stage-dot relative w-[11px] h-[11px] rounded-full"></span>
                            <span class="fm-stage-label mt-3 text-[11px] sm:text-sm font-bold">{{ $stage }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- ================= 2. HOW IT WORKS ================= --}}
    <section id="how" class="bg-white py-24 md:py-32">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="max-w-2xl">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">How it works</p>
                <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.02]" style="font-size: clamp(2.2rem, 5vw, 3.75rem);">Four steps. We do the heavy lifting.</h2>
            </div>

            <ol class="mt-16 grid md:grid-cols-2 lg:grid-cols-4 border-t border-[#1A1C4B]/15">
                @foreach ($steps as $i => $step)
                    <li class="py-8 md:pr-8 border-b lg:border-b-0 border-[#1A1C4B]/15 {{ $i > 0 ? 'lg:border-l lg:pl-8' : '' }}">
                        <span class="block text-5xl font-extrabold tracking-tight text-[#f97316] tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-6 text-xl font-extrabold tracking-tight">{{ $step['t'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-[#1A1C4B]/65">{{ $step['d'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================= 3. SERVICES ================= --}}
    <section id="services" class="bg-[#FAF8F5] py-24 md:py-32">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">What we clean</p>
                    <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.02]" style="font-size: clamp(2.2rem, 5vw, 3.75rem);">If it can be worn or slept on, we have it covered.</h2>
                </div>
                <a href="/services" class="text-sm font-bold border-b-2 border-[#1A1C4B] hover:border-[#f97316] hover:text-[#f97316] transition-colors pb-0.5">All services</a>
            </div>

            <div x-data="{ active: 0 }" class="mt-14 grid lg:grid-cols-12 gap-12 lg:gap-16">

                <ol class="lg:col-span-7 border-t border-[#1A1C4B]/15">
                    @foreach ($serviceRows as $i => $svc)
                        <li>
                            <a href="{{ $svc['id'] ? '/service?id=' . $svc['id'] : '/services' }}"
                                @mouseenter="active = {{ $i }}" @focus="active = {{ $i }}"
                                class="group flex items-start gap-5 sm:gap-8 py-7 border-b border-[#1A1C4B]/15 transition-colors"
                                :class="active === {{ $i }} ? 'text-[#f97316]' : 'text-[#1A1C4B]'">
                                <span class="pt-2 text-xs font-bold tabular-nums text-[#1A1C4B]/40 w-6 shrink-0">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>

                                <span class="flex-1 min-w-0">
                                    <span class="block text-3xl sm:text-4xl font-extrabold tracking-[-0.02em] leading-tight">{{ $svc['name'] }}</span>
                                    @if ($svc['description'])
                                        <span class="mt-2 block max-w-md text-[15px] leading-relaxed text-[#1A1C4B]/65">{{ \Illuminate\Support\Str::limit($svc['description'], 140) }}</span>
                                    @endif
                                    @if ($svc['from'] || $svc['turnaround'])
                                        <span class="mt-3 block text-xs font-bold uppercase tracking-wider text-[#1A1C4B]/50">
                                            @if ($svc['from'])From KES {{ number_format($svc['from']) }}@endif
                                            @if ($svc['from'] && $svc['turnaround']) &middot; @endif
                                            @if ($svc['turnaround']){{ $svc['turnaround'] }} turnaround @endif
                                        </span>
                                    @endif
                                </span>

                                @if ($svc['image'])
                                    <img src="{{ $svc['image'] }}" alt="" loading="lazy" class="lg:hidden w-20 h-20 object-cover shrink-0">
                                @endif
                                <span aria-hidden="true" class="hidden lg:block pt-1 text-2xl font-bold transition-transform group-hover:translate-x-1">&rarr;</span>
                            </a>
                        </li>
                    @endforeach
                </ol>

                {{-- Preview that follows the hovered / focused service (desktop) --}}
                <div class="hidden lg:block lg:col-span-5">
                    <div class="sticky top-28 aspect-[4/5] bg-[#1A1C4B] overflow-hidden">
                        @foreach ($serviceRows as $i => $svc)
                            <div x-show="active === {{ $i }}" x-transition.opacity.duration.300ms style="{{ $i > 0 ? 'display: none;' : '' }}" class="absolute inset-0">
                                @if ($svc['image'])
                                    <img src="{{ $svc['image'] }}" alt="{{ $svc['name'] }}" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full p-10 flex flex-col justify-between">
                                        <span class="text-7xl font-extrabold text-[#f97316] tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="text-4xl font-extrabold tracking-tight text-white leading-tight">{{ $svc['name'] }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= 4. NUMBERS ================= --}}
    <section class="bg-[#1A1C4B] text-white">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
                @foreach ($stats as $stat)
                    <div class="py-12 sm:py-16 sm:px-10 first:sm:pl-0 last:sm:pr-0">
                        <p class="font-extrabold tracking-[-0.04em] leading-none tabular-nums" style="font-size: clamp(3.5rem, 8vw, 6rem);" x-data="animatedNumber({{ $stat['value'] }})">
                            <span x-text="value">{{ $stat['value'] }}</span><span class="text-[#f97316]">+</span>
                        </p>
                        <p class="mt-4 text-xs font-bold uppercase tracking-[0.2em] text-white/60">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= 5. THE FRESHMARK STANDARD ================= --}}
    <section class="bg-white py-24 md:py-32">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-12 lg:gap-16">
            <div class="lg:col-span-5">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">The FreshMark standard</p>
                <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.02]" style="font-size: clamp(2.2rem, 5vw, 3.75rem);">Laundry that keeps its word.</h2>
            </div>

            <div class="lg:col-span-7 border-t border-[#1A1C4B]/15">
                <div class="py-8 border-b border-[#1A1C4B]/15">
                    <h3 class="text-xl font-extrabold tracking-tight">Tracked, not guessed.</h3>
                    <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-[#1A1C4B]/65">Every order moves through Received, Washing, Drying, Ironing and Ready. Follow it from your dashboard and get a message the moment it is ready.</p>
                </div>
                <div class="py-8 border-b border-[#1A1C4B]/15">
                    <h3 class="text-xl font-extrabold tracking-tight">Pickup and delivery in Kitengela.</h3>
                    <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-[#1A1C4B]/65">We collect from customers within 8 km of Kitengela Town. Outside the zone? Drop your garments at our store and we handle the rest.</p>
                </div>
                <div class="py-8 border-b border-[#1A1C4B]/15">
                    <h3 class="text-xl font-extrabold tracking-tight">Points that pay you back.</h3>
                    <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-[#1A1C4B]/65">Earn loyalty points on paid orders and redeem them once your balance reaches KES 200. Invite friends and earn bonus points when they join.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= 6. CUSTOMER WORDS (real reviews only) ================= --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-[#FAF8F5] py-24 md:py-32">
            <div class="max-w-7xl mx-auto px-5 sm:px-8">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">Customer words</p>
                <div class="mt-12 grid md:grid-cols-3 gap-10 lg:gap-14">
                    @foreach ($testimonials as $t)
                        <figure class="border-t-2 border-[#1A1C4B] pt-6">
                            <blockquote class="text-xl font-bold leading-snug tracking-tight">&ldquo;{{ \Illuminate\Support\Str::limit($t->comment, 170) }}&rdquo;</blockquote>
                            <figcaption class="mt-5 text-sm text-[#1A1C4B]/60">
                                <span class="font-bold text-[#1A1C4B]">{{ \Illuminate\Support\Str::before(trim($t->name), ' ') }}</span>
                                &middot; {{ (int) $t->rating }}/5
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================= 7. FINAL CALL ================= --}}
    <section class="bg-[#1A1C4B] text-white py-24 md:py-32">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <h2 class="font-extrabold tracking-[-0.035em] leading-[0.98] max-w-4xl" style="font-size: clamp(2.6rem, 6.5vw, 5.25rem);">
                Fresh laundry is one <span class="text-[#f97316]">pickup</span> away.
            </h2>

            <div class="mt-12 flex flex-wrap items-center gap-x-10 gap-y-6">
                <a href="#pickup" class="inline-flex items-center bg-[#f97316] hover:bg-white hover:text-[#1A1C4B] text-white font-bold text-[13px] uppercase tracking-[0.12em] px-8 py-4 transition-colors">
                    Schedule a pickup
                </a>
                <div class="text-sm leading-relaxed">
                    <a href="tel:{{ $phoneTel }}" class="block text-lg font-bold hover:text-[#f97316] transition-colors">{{ $phone }}</a>
                    <a href="mailto:{{ $email }}" class="text-white/60 hover:text-white transition-colors">{{ $email }}</a>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    document.addEventListener('alpine:init', () => {

        // ---- Promo popup: once per visit, after 60 seconds ----
        Alpine.data('promoModal', () => ({
            show: false,
            init() {
                let seen = false;
                try { seen = sessionStorage.getItem('fm_promo_seen') === '1'; } catch (e) { /* storage blocked */ }
                if (!seen) setTimeout(() => { this.show = true; }, 60000);
            },
            close() {
                this.show = false;
                try { sessionStorage.setItem('fm_promo_seen', '1'); } catch (e) { /* storage blocked */ }
            }
        }));

        // ---- Pickup booking (geofenced) ----
        Alpine.data('bookingWidget', () => ({
            // Keep these in step with the server check in OrderController::storeOnlineOrder (8 km)
            maxRadiusKm: 8,
            shopLat: -1.4706,
            shopLng: 36.9660,
            isCustomer: @json($isCustomer),

            pickupDate: '',
            pickupAddress: '',
            userLat: null,
            userLng: null,
            distanceKm: null,
            locating: false,
            locationError: '',
            formError: '',
            minDate: '',

            init() {
                const now = new Date();
                now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                this.minDate = now.toISOString().slice(0, 16);
            },

            get isOutOfZone() { return this.distanceKm !== null && this.distanceKm > this.maxRadiusKm; },
            get canSubmit() { return this.distanceKm !== null && !this.isOutOfZone && !this.locating; },

            get buttonText() {
                if (this.locating) return 'Checking location...';
                if (this.distanceKm === null) return 'Verify location first';
                if (this.isOutOfZone) return 'Outside pickup zone';
                return 'Request pickup';
            },
            get statusText() {
                if (this.locating) return 'Locating you...';
                if (this.distanceKm === null) return 'Allow location to check coverage';
                if (this.isOutOfZone) return 'Outside our ' + this.maxRadiusKm + ' km zone (' + this.distanceKm + ' km)';
                return 'In range (' + this.distanceKm + ' km away)';
            },
            get dotClass() {
                if (this.locating) return 'bg-[#f97316] animate-pulse';
                if (this.distanceKm === null) return 'bg-white/40';
                return this.isOutOfZone ? 'bg-red-400' : 'bg-emerald-400';
            },
            get textClass() {
                if (this.distanceKm === null) return 'text-white/70';
                return this.isOutOfZone ? 'text-orange-200' : 'text-white';
            },

            detect() {
                this.locationError = '';
                this.formError = '';

                if (!('geolocation' in navigator)) {
                    this.locationError = 'Location is not supported on this device.';
                    return;
                }
                this.locating = true;

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.userLat = pos.coords.latitude;
                        this.userLng = pos.coords.longitude;

                        // Haversine distance to the shop
                        const R = 6371;
                        const rad = (d) => d * Math.PI / 180;
                        const dLat = rad(this.userLat - this.shopLat);
                        const dLon = rad(this.userLng - this.shopLng);
                        const a = Math.sin(dLat / 2) ** 2 +
                                  Math.cos(rad(this.shopLat)) * Math.cos(rad(this.userLat)) * Math.sin(dLon / 2) ** 2;
                        this.distanceKm = Number((R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))).toFixed(1));
                        this.locating = false;
                    },
                    () => {
                        this.locating = false;
                        this.distanceKm = null;
                        this.locationError = 'Location is off. Enable it in your browser to check if we cover you.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            },

            submit() {
                this.formError = '';

                if (this.distanceKm === null) { this.formError = 'Please verify your location first.'; return; }
                if (this.isOutOfZone) { return; }
                if (!this.pickupDate) { this.formError = 'Please choose a pickup time.'; return; }
                if (new Date(this.pickupDate).getTime() < Date.now() - 60000) { this.formError = 'Please choose a time in the future.'; return; }
                if (!this.pickupAddress.trim()) { this.formError = 'Please enter your pickup address.'; return; }

                const params = new URLSearchParams({
                    date: this.pickupDate,
                    address: this.pickupAddress.trim(),
                    lat: this.userLat,
                    lng: this.userLng,
                    dist: this.distanceKm
                });
                const target = '/orders/new?' + params.toString();

                if (this.isCustomer) {
                    window.location.href = target;
                    return;
                }

                // Guests sign in first; the login page sends them on to this URL afterwards
                try { sessionStorage.setItem('freshmark_after_login', target); } catch (e) { /* storage blocked */ }
                window.location.href = '/login?next=' + encodeURIComponent(target);
            }
        }));

        // ---- Count-up numbers (start when scrolled into view) ----
        Alpine.data('animatedNumber', (endValue) => ({
            value: endValue,
            init() {
                if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                this.value = 0;
                const observer = new IntersectionObserver((entries) => {
                    if (!entries[0].isIntersecting) return;
                    observer.disconnect();

                    let start = null;
                    const duration = 1800;
                    const step = (ts) => {
                        if (start === null) start = ts;
                        const p = Math.min((ts - start) / duration, 1);
                        this.value = Math.round((p * (2 - p)) * endValue);
                        if (p < 1) requestAnimationFrame(step);
                    };
                    requestAnimationFrame(step);
                }, { threshold: 0.3 });
                observer.observe(this.$el);
            }
        }));
    });
</script>

</x-layouts.app>