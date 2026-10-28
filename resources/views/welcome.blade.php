<x-layouts.app :title="\App\Models\Setting::where('key', 'meta_title')->value('value') ?: 'Kitengela Laundry & Dry Cleaning | Pickup & Delivery | FreshMark'">

@php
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
    $cfg = fn (string $key, $default = null) => (isset($cfgData[$key]) && trim((string) $cfgData[$key]) !== '') ? $cfgData[$key] : $default;

    $heading1 = array_key_exists('hero_heading_1', $cfgData) ? trim((string) $cfgData['hero_heading_1']) : 'Laundry & dry cleaning';
    $heading2 = array_key_exists('hero_heading_2', $cfgData) ? trim((string) $cfgData['hero_heading_2']) : 'in Kitengela.';
    if ($heading1 === '' && $heading2 === '') {
        $heading1 = 'Laundry & dry cleaning';
        $heading2 = 'in Kitengela.';
    }
    $heroText = $cfg('hero_description', 'Washing, dry cleaning and ironing collected from your door, cleaned with care and tracked at every stage until it is back with you.');

    $heroEyebrow  = $cfg('hero_eyebrow', 'Laundry & dry cleaning · Kitengela, Kenya');
    $ctaPrimary   = $cfg('hero_cta_primary_text', 'Schedule a pickup');
    $ctaSecondary = $cfg('hero_cta_secondary_text', 'View services');

    $phone        = (string) $cfg('contact_phone', '0729 998 509');
    $phoneDigits  = preg_replace('/\D/', '', $phone);
    $phoneTel     = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;
    $email        = (string) $cfg('contact_email', $cfg('support_email', 'info@freshmarkdrycleaners.co.ke'));
    $businessName = (string) $cfg('business_name', 'FreshMark Dry Cleaners');

    $resolveUrl = function ($path) {
        if (! $path) return null;
        if (preg_match('#^(https?:)?//#', $path)) return $path;
        if (str_starts_with($path, '/')) return url($path);
        return asset('storage/' . ltrim($path, '/'));
    };

    $promoActive = $cfg('promo_banner_type') === 'active' && $cfg('promo_banner_image');
    $promoImage  = $promoActive ? $resolveUrl($cfg('promo_banner_image')) : null;
    $promoLink   = (string) $cfg('promo_banner_link', '/login');

    /* Services (+ starting price, + photos for the mosaic) */
    $serviceRows = [];
    try {
        $ruleKey = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') ? 'service_type_id' : 'service_id';
        $minPrices = \Illuminate\Support\Facades\DB::table('pricing_rules')
            ->select($ruleKey, \Illuminate\Support\Facades\DB::raw('MIN(price) as min_price'))
            ->groupBy($ruleKey)
            ->pluck('min_price', $ruleKey);

        $serviceRows = \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->limit(9)->get()->map(function ($s) use ($minPrices, $resolveUrl) {
            $gallery = $s->gallery ?? [];
            if (is_string($gallery)) $gallery = json_decode($gallery, true) ?: [];

            return [
                'id'          => $s->id,
                'name'        => $s->name,
                'description' => $s->description ?? '',
                'image'       => $resolveUrl($s->image_url ?? $s->image_path ?? null),
                'gallery'     => array_values(array_filter(array_map($resolveUrl, (array) $gallery))),
                'turnaround'  => $s->turnaround_time ?? null,
                'from'        => isset($minPrices[$s->id]) ? (float) $minPrices[$s->id] : null,
            ];
        })->all();
    } catch (\Throwable $e) {
        \Log::error('Homepage services load failed: ' . $e->getMessage());
    }

    if (count($serviceRows) === 0) {
        $serviceRows = [
            ['id' => null, 'name' => 'Dry cleaning',     'description' => 'Careful, professional cleaning for suits, dresses and delicate garments.', 'image' => null, 'gallery' => [], 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Wash & fold',      'description' => 'Everyday laundry washed, dried and folded.',                               'image' => null, 'gallery' => [], 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Ironing',          'description' => 'Crisp, sharp pressing for shirts, trousers and uniforms.',                  'image' => null, 'gallery' => [], 'turnaround' => null, 'from' => null],
            ['id' => null, 'name' => 'Duvets & bedding', 'description' => 'Large items cleaned and returned fresh.',                                   'image' => null, 'gallery' => [], 'turnaround' => null, 'from' => null],
        ];
    }

    /* Hero mosaic */
    $photos = [];
    foreach (preg_split('/[\r\n,]+/', (string) $cfg('hero_mosaic_images', '')) ?: [] as $p) {
        $p = trim($p);
        if ($p !== '' && ($u = $resolveUrl($p))) {
            $photos[] = ['src' => $u, 'alt' => 'Laundry and dry cleaning in Kitengela by FreshMark'];
        }
    }
    foreach ($serviceRows as $s) {
        if ($s['image']) $photos[] = ['src' => $s['image'], 'alt' => $s['name'] . ' in Kitengela - FreshMark'];
        foreach ($s['gallery'] as $g) $photos[] = ['src' => $g, 'alt' => $s['name'] . ' in Kitengela - FreshMark'];
    }
    $seen = [];
    $photos = array_values(array_filter($photos, function ($p) use (&$seen) {
        if (isset($seen[$p['src']])) return false;
        return $seen[$p['src']] = true;
    }));
    $photos = array_slice($photos, 0, 12);

    $brandTiles = [
        ['Pressed',   'bg-[#1A1C4B] text-white'],
        ['Folded',    'bg-[#f97316] text-white'],
        ['Delivered', 'bg-[#FAF8F5] text-[#1A1C4B] border border-[#1A1C4B]/15'],
        ['Tracked',   'bg-[#1A1C4B] text-white'],
        ['Fresh',     'bg-[#f97316] text-white'],
        ['Kitengela', 'bg-[#FAF8F5] text-[#1A1C4B] border border-[#1A1C4B]/15'],
    ];
    $tiles = [];
    $b = 0;
    foreach ($photos as $i => $p) {
        $tiles[] = ['type' => 'img'] + $p;
        if (($i + 1) % 3 === 0 && $b < count($brandTiles)) {
            $tiles[] = ['type' => 'brand', 'text' => $brandTiles[$b][0], 'cls' => $brandTiles[$b][1]];
            $b++;
        }
    }
    while (count($tiles) < 8) {
        $bt = $brandTiles[$b % count($brandTiles)];
        $tiles[] = ['type' => 'brand', 'text' => $bt[0], 'cls' => $bt[1]];
        $b++;
    }

    $mosaicCols = [[], [], [], []];
    foreach ($tiles as $i => $tile) $mosaicCols[$i % 4][] = $tile;
    $mosaicSpeeds  = [46, 60, 52, 66];
    $mosaicAspects = ['aspect-[4/5]', 'aspect-square', 'aspect-[3/4]', 'aspect-[5/4]'];

    $whyImage = $resolveUrl($cfg('why_image')) ?: ($photos[1]['src'] ?? ($photos[0]['src'] ?? null));

    /* Reviews (real ones only) */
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

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }

    // Pickup-zone rule. Turn off with PICKUP_GEOFENCE=false in .env (testing only).
    $geofence = (bool) config('freshmark.pickup_geofence', true);

    /* ---- Editable text blocks (CMS keys, with the previous wording as defaults) ---- */
    $pickupTitle = $cfg('pickup_title', 'Schedule a pickup in Kitengela');

    $trustHeading = $cfg('trust_heading', 'Trusted by families and businesses in Kitengela');
    $statDefaults = [[2, 'Years in business'], [500, 'Customers served'], [900, 'Orders completed']];
    $stats = [];
    foreach ($statDefaults as $i => [$dv, $dl]) {
        $n = $i + 1;
        $stats[] = ['value' => max(0, (int) preg_replace('/\D/', '', (string) $cfg("stat_{$n}_value", $dv))), 'label' => $cfg("stat_{$n}_label", $dl)];
    }

    $svEyebrow = $cfg('services_eyebrow', 'What we clean');
    $svHigh    = $cfg('services_heading_highlight', 'Laundry & dry cleaning');
    $svRest    = $cfg('services_heading_rest', 'services in Kitengela');
    $svDesc    = $cfg('services_description', 'Everything you wear or sleep on, cleaned with care and returned to your door. Starting prices shown below, with the full price list on each service page.');

    $howEyebrow = $cfg('how_eyebrow', 'How it works');
    $howH1      = $cfg('how_heading_1', 'How FreshMark');
    $howH2      = $cfg('how_heading_2', 'works');
    $howDesc    = $cfg('how_description', 'Four simple steps. You choose the time, we do the heavy lifting.');

    $stepDefaults = [
        ['Schedule',           'Pick a time and your address. Sign in to confirm and you are done in under a minute.',
         '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
        ['We collect',         'Our rider comes to your door in Kitengela at the time you chose.',
         '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>'],
        ['We clean and press', 'Dry cleaning, washing and ironing by our team, tracked at every stage.',
         '<rect x="4" y="2" width="16" height="20" rx="2"/><circle cx="12" cy="14" r="4"/><path d="M8 6h.01M12 6h.01"/>'],
        ['Back at your door',  'We message you the moment it is ready. Collect with your barcode or have it delivered.',
         '<path d="M3 11l9-8 9 8v10a1 1 0 01-1 1H4a1 1 0 01-1-1z"/><path d="M9 22V12h6v10"/>'],
    ];
    $steps = [];
    foreach ($stepDefaults as $i => [$dt, $dd, $di]) {
        $n = $i + 1;
        $steps[] = ['t' => $cfg("step_{$n}_title", $dt), 'd' => $cfg("step_{$n}_text", $dd), 'icon' => $di];
    }

    $stages = ['Received', 'Washing', 'Drying', 'Ironing', 'Ready'];

    $whyEyebrow = $cfg('why_eyebrow', 'Why FreshMark');
    $whyH1      = $cfg('why_heading_1', '3 reasons to choose');
    $whyH2      = $cfg('why_heading_2', 'FreshMark');
    $whyDefaults = [
        ['Tracked, not guessed', 'Every order moves through Received, Washing, Drying, Ironing and Ready. Follow it from your dashboard and get a message the moment it is ready.'],
        ['Pickup and delivery in Kitengela', 'We collect from customers within 8 km of Kitengela Town. Outside the zone? Drop your garments at our store and we handle the rest.'],
        ['Points that pay you back', 'Earn loyalty points on paid orders and redeem them once your balance reaches KES 200. Invite friends and earn bonus points when they join.'],
    ];
    $whys = [];
    foreach ($whyDefaults as $i => [$dt, $dd]) {
        $n = $i + 1;
        $whys[] = ['t' => $cfg("why_{$n}_title", $dt), 'd' => $cfg("why_{$n}_text", $dd)];
    }

    $revEyebrow = $cfg('reviews_eyebrow', 'Customer words');
    $revHeading = $cfg('reviews_heading', 'What Kitengela says about us');

    $serviceNames = collect($serviceRows)->pluck('name')->map(fn ($n) => mb_strtolower($n))->implode(', ');

    $faqDefaults = [
        ['Do you offer laundry pickup and delivery in Kitengela?',
         'Yes. We collect and deliver within 8 km of Kitengela Town. Schedule a pickup online, choose a time and address, and our rider comes to your door.'],
        ['Which laundry and dry cleaning services do you offer?',
         'We offer ' . $serviceNames . '. Open the services page for the full list with starting prices and turnaround times.'],
        ['How can I track my laundry?',
         'Every order moves through Received, Washing, Drying, Ironing and Ready. Sign in to your dashboard to follow it, and we message you the moment it is ready.'],
        ['What if I live outside your pickup zone?',
         'You are welcome to drop your garments at our store in Kitengela, and we will take care of the rest.'],
        ['How can I pay?',
         'You can pay with M-Pesa, cash or card.'],
        ['Do you have a loyalty programme?',
         'Yes. You earn loyalty points on paid orders and can redeem them once your balance reaches KES 200. You also earn bonus points when friends join with your referral code.'],
    ];
    $faqs = [];
    foreach ($faqDefaults as $i => [$dq, $da]) {
        $n = $i + 1;
        $faqs[] = ['q' => $cfg("faq_{$n}_q", $dq), 'a' => $cfg("faq_{$n}_a", $da)];
    }
    $faqEyebrow = $cfg('faq_eyebrow', 'FAQs');
    $faqHeading = $cfg('faq_heading', 'Good to know');
    $faqDesc    = $cfg('faq_description', 'Common questions about laundry and dry cleaning in Kitengela.');

    $ctaBadge  = $cfg('cta_badge', 'Pickup & delivery in Kitengela');
    $ctaBefore = $cfg('cta_heading_before', 'Fresh laundry is one');
    $ctaHigh   = $cfg('cta_heading_highlight', 'pickup');
    $ctaAfter  = $cfg('cta_heading_after', 'away.');
    $ctaSupport = $cfg('cta_support_text', 'Questions? Call or write to us.');

    /* SEO */
    $metaTitle = $cfg('meta_title', 'Kitengela Laundry & Dry Cleaning | Pickup & Delivery | FreshMark');
    $metaDescription = $cfg('meta_description', 'FreshMark Dry Cleaners offers laundry, dry cleaning, ironing and duvet cleaning in Kitengela, with pickup and delivery to your door and live order tracking.');
    $ogImage = $resolveUrl($cfg('og_image')) ?: ($photos[0]['src'] ?? null);

    $sameAs = array_values(array_filter([
        $cfg('social_facebook', $cfg('facebook_url')),
        $cfg('social_instagram', $cfg('instagram_url')),
        $cfg('social_tiktok', $cfg('tiktok_url')),
        $cfg('social_x', $cfg('twitter_url')),
    ]));

    $localBusiness = [
        '@context'    => 'https://schema.org',
        '@type'       => 'DryCleaningOrLaundry',
        'name'        => $businessName,
        'url'         => url('/'),
        'telephone'   => $phoneTel,
        'email'       => $email,
        'description' => $metaDescription,
        'areaServed'  => ['@type' => 'City', 'name' => 'Kitengela'],
        'address'     => ['@type' => 'PostalAddress', 'addressLocality' => 'Kitengela', 'addressCountry' => 'KE'],
        'geo'         => ['@type' => 'GeoCoordinates', 'latitude' => -1.4706, 'longitude' => 36.9660],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name'  => 'Laundry and dry cleaning services',
            'itemListElement' => collect($serviceRows)->map(fn ($s) => [
                '@type' => 'Offer',
                'itemOffered' => ['@type' => 'Service', 'name' => $s['name'], 'description' => $s['description'] ?: null],
            ])->values()->all(),
        ],
    ];
    if ($ogImage) $localBusiness['image'] = $ogImage;
    if ($sameAs) $localBusiness['sameAs'] = $sameAs;
    if ($ratingAvg && $ratingCount > 0) {
        $localBusiness['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $ratingAvg, 'reviewCount' => $ratingCount];
    }

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type'    => 'FAQPage',
        'mainEntity' => collect($faqs)->map(fn ($f) => [
            '@type' => 'Question',
            'name'  => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ])->all(),
    ];
    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;

    $eyebrow = 'text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]';
    $h2Style = 'font-size: clamp(2rem, 4.6vw, 3.4rem);';
    $btnPrimary = 'inline-flex items-center justify-center bg-[#f97316] hover:bg-[#ea580c] text-white font-bold text-[13px] uppercase tracking-[0.1em] px-7 py-4 rounded-lg transition-colors';
    $btnOutline = 'inline-flex items-center justify-center border-2 border-[#1A1C4B] text-[#1A1C4B] hover:bg-[#1A1C4B] hover:text-white font-bold text-[13px] uppercase tracking-[0.1em] px-7 py-[14px] rounded-lg transition-colors';
@endphp

<x-slot name="head">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="theme-color" content="#1A1C4B">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $businessName }}">
    <meta property="og:locale" content="en_KE">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url('/') }}">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif

    <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @if ($ogImage)<meta name="twitter:image" content="{{ $ogImage }}">@endif

    <script type="application/ld+json">{!! json_encode($localBusiness, $jsonFlags) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, $jsonFlags) !!}</script>
</x-slot>

<style>
    [x-cloak] { display: none !important; }

    .fm-fade {
        -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 12%, #000 88%, transparent 100%);
                mask-image: linear-gradient(to bottom, transparent 0, #000 12%, #000 88%, transparent 100%);
    }
    .fm-col { animation: fmUp var(--dur, 50s) linear infinite; will-change: transform; }
    .fm-col.fm-rev { animation-name: fmDown; }
    .fm-mosaic:hover .fm-col { animation-play-state: paused; }
    @keyframes fmUp   { from { transform: translateY(0); }    to { transform: translateY(-50%); } }
    @keyframes fmDown { from { transform: translateY(-50%); } to { transform: translateY(0); } }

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
        .fm-col, .fm-stage-dot, .fm-stage-label, .fm-stages-fill { animation: none !important; }
        .fm-copy-2 { display: none; }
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
    <section class="relative bg-white pt-12 sm:pt-16 lg:pt-20">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 text-center">
            <p class="{{ $eyebrow }}">{{ $heroEyebrow }}</p>

            <h1 class="mt-5 font-extrabold tracking-[-0.035em] leading-[1]" style="font-size: clamp(2.5rem, 7.2vw, 5.6rem);">
                @if ($heading1 !== '')<span class="block">{{ $heading1 }}</span>@endif
                @if ($heading2 !== '')<span class="block text-[#f97316]">{{ $heading2 }}</span>@endif
            </h1>

            <p class="mt-6 mx-auto max-w-2xl text-base sm:text-lg leading-relaxed text-[#1A1C4B]/70">{{ $heroText }}</p>

            <div class="mt-8 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3">
                <a href="#pickup" class="{{ $btnPrimary }}">{{ $ctaPrimary }}</a>
                <a href="#services" class="{{ $btnOutline }}">{{ $ctaSecondary }}</a>
            </div>

            @if ($ratingAvg)
                <p class="mt-6 text-sm text-[#1A1C4B]/60">
                    <span class="font-bold text-[#1A1C4B]">{{ number_format($ratingAvg, 1) }} / 5</span>
                    from {{ number_format($ratingCount) }} customer {{ \Illuminate\Support\Str::plural('review', $ratingCount) }}
                </p>
            @endif
        </div>

        {{-- Continuous mosaic --}}
        <div class="max-w-6xl mx-auto px-5 sm:px-8 mt-10 sm:mt-14">
            <div class="fm-mosaic fm-fade relative h-[400px] sm:h-[500px] lg:h-[580px] overflow-hidden rounded-3xl bg-[#FAF8F5] p-2 sm:p-3">
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 sm:gap-3 h-full">
                    @foreach ($mosaicCols as $ci => $col)
                        <div class="h-full overflow-hidden {{ $ci === 3 ? 'hidden sm:block' : '' }}">
                            <div class="fm-col {{ $ci % 2 === 1 ? 'fm-rev' : '' }}" style="--dur: {{ $mosaicSpeeds[$ci] }}s;">
                                @foreach ([1, 2] as $copy)
                                    <div class="{{ $copy === 2 ? 'fm-copy-2' : '' }}" @if ($copy === 2) aria-hidden="true" @endif>
                                        @foreach ($col as $ti => $tile)
                                            @php $aspect = $mosaicAspects[($ci * 2 + $ti) % 4]; @endphp
                                            @if ($tile['type'] === 'img')
                                                <div class="mb-2 sm:mb-3 overflow-hidden rounded-2xl bg-slate-200 {{ $aspect }}">
                                                    <img src="{{ $tile['src'] }}" alt="{{ $copy === 1 ? $tile['alt'] : '' }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                                </div>
                                            @else
                                                <div class="mb-2 sm:mb-3 rounded-2xl p-4 sm:p-5 flex items-end {{ $aspect }} {{ $tile['cls'] }}">
                                                    <span class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-none">{{ $tile['text'] }}<span class="text-[#f97316]">.</span></span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Pickup booking bar --}}
        <div id="pickup" x-data="bookingWidget()" class="relative z-10 max-w-5xl mx-auto px-5 sm:px-8 -mt-8 sm:-mt-10 pb-16 sm:pb-20 scroll-mt-24">
            <div class="rounded-2xl bg-white border border-slate-200 p-5 sm:p-7 shadow-[0_24px_60px_-24px_rgba(26,28,75,0.35)]">

                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 pb-4 mb-5 border-b border-dashed border-[#1A1C4B]/20">
                    <div>
                        <p class="{{ $eyebrow }}">Pickup request</p>
                        <h2 class="mt-1 text-xl sm:text-2xl font-extrabold tracking-tight">{{ $pickupTitle }}</h2>
                    </div>
                    @if ($geofence)
                        <p class="inline-flex items-center gap-2 text-xs font-semibold text-[#1A1C4B]/60">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Pickup &amp; delivery within 8 km
                        </p>
                    @else
                        <p class="inline-flex items-center gap-2 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-3 py-1">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Testing mode: all locations allowed
                        </p>
                    @endif
                </div>

                <form @submit.prevent="submit()" novalidate class="grid gap-4 lg:grid-cols-12 lg:items-end">

                    <div class="lg:col-span-3">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-[#1A1C4B]/55">Location{{ $geofence ? '' : ' (optional)' }}</span>
                        <button type="button" @click="detect()" :disabled="locating"
                            class="mt-1.5 w-full flex items-center justify-between gap-3 rounded-lg border border-slate-200 hover:border-[#f97316] px-3 py-3 text-left text-sm transition-colors disabled:opacity-70">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="dotClass"></span>
                                <span class="truncate" :class="textClass" x-text="statusText"></span>
                            </span>
                            <span class="shrink-0 text-[11px] font-bold uppercase tracking-wider text-[#f97316]" x-text="distanceKm === null ? 'Detect' : 'Retry'"></span>
                        </button>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="pickupTime" class="block text-[10px] font-bold uppercase tracking-[0.18em] text-[#1A1C4B]/55">Pickup time</label>
                        <input id="pickupTime" type="datetime-local" x-model="pickupDate" :min="minDate" required
                            class="mt-1.5 w-full rounded-lg border border-slate-200 focus:border-[#f97316] focus:ring-1 focus:ring-[#f97316] outline-none px-3 py-3 text-sm text-[#1A1C4B] transition-colors">
                    </div>

                    <div class="lg:col-span-4">
                        <label for="pickupAddress" class="block text-[10px] font-bold uppercase tracking-[0.18em] text-[#1A1C4B]/55">Pickup address</label>
                        <input id="pickupAddress" type="text" x-model="pickupAddress" maxlength="255" placeholder="Estate, house number, landmark" required
                            class="mt-1.5 w-full rounded-lg border border-slate-200 focus:border-[#f97316] focus:ring-1 focus:ring-[#f97316] outline-none px-3 py-3 text-sm text-[#1A1C4B] placeholder:text-slate-400 transition-colors">
                    </div>

                    <div class="lg:col-span-2">
                        <button type="submit" :disabled="!canSubmit"
                            class="w-full py-3.5 rounded-lg text-[13px] font-bold uppercase tracking-[0.1em] transition-colors"
                            :class="canSubmit ? 'bg-[#f97316] hover:bg-[#ea580c] text-white' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                            x-text="buttonText"></button>
                    </div>

                    <div class="lg:col-span-12 space-y-1 empty:hidden">
                        <p x-show="locationError" style="display: none;" x-text="locationError" class="text-sm text-red-600" role="alert"></p>
                        <p x-show="isOutOfZone" style="display: none;" class="text-sm text-red-600">
                            We cannot collect from your location yet. You are welcome to drop your garments at our store.
                        </p>
                        <p x-show="formError" style="display: none;" x-text="formError" class="text-sm text-red-600" role="alert"></p>
                    </div>
                </form>
            </div>
        </div>
    </section>

    {{-- ================= 2. TRUST NUMBERS ================= --}}
    <section class="bg-[#FAF8F5] border-y border-[#1A1C4B]/10">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 py-10 sm:py-12">
            <h2 class="text-center text-lg sm:text-xl font-extrabold tracking-tight">{{ $trustHeading }}</h2>
            <dl class="mt-8 grid grid-cols-3 gap-4 text-center">
                @foreach ($stats as $stat)
                    <div>
                        <dt class="order-2 mt-2 text-[10px] sm:text-xs font-bold uppercase tracking-[0.16em] text-[#1A1C4B]/55">{{ $stat['label'] }}</dt>
                        <dd class="font-extrabold tracking-[-0.03em] leading-none tabular-nums" style="font-size: clamp(2rem, 6vw, 3.6rem);" x-data="animatedNumber({{ $stat['value'] }})">
                            <span x-text="value">{{ $stat['value'] }}</span><span class="text-[#f97316]">+</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= 3. SERVICES ================= --}}
    <section id="services" class="bg-white py-20 md:py-28 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="{{ $eyebrow }}">{{ $svEyebrow }}</p>
                    <h2 class="mt-3 font-extrabold tracking-[-0.03em] leading-[1.05]" style="{{ $h2Style }}">
                        <span class="text-[#f97316]">{{ $svHigh }}</span> {{ $svRest }}
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-[#1A1C4B]/65">{{ $svDesc }}</p>
                </div>
                <a href="/services" class="text-sm font-bold border-b-2 border-[#1A1C4B] hover:border-[#f97316] hover:text-[#f97316] transition-colors pb-0.5">All services &amp; prices</a>
            </div>

            <ul class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @php $tileBg = ['bg-[#1A1C4B] text-white', 'bg-[#f97316] text-white', 'bg-[#FAF8F5] text-[#1A1C4B]']; @endphp
                @foreach ($serviceRows as $i => $svc)
                    <li>
                        <a href="{{ $svc['id'] ? '/service?id=' . $svc['id'] : '/services' }}"
                            class="group h-full flex flex-col rounded-2xl border border-slate-200 bg-white overflow-hidden hover:border-[#f97316] transition-colors">

                            <div class="aspect-[4/3] overflow-hidden">
                                @if ($svc['image'])
                                    <img src="{{ $svc['image'] }}" alt="{{ $svc['name'] }} in Kitengela" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
                                @else
                                    <div class="w-full h-full p-6 flex flex-col justify-between {{ $tileBg[$i % 3] }}">
                                        <span class="text-5xl font-extrabold tabular-nums opacity-90">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="text-2xl font-extrabold tracking-tight leading-tight">{{ $svc['name'] }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 flex flex-col p-5 sm:p-6">
                                <h3 class="text-xl font-extrabold tracking-tight">{{ $svc['name'] }}</h3>
                                @if ($svc['description'])
                                    <p class="mt-2 text-[15px] leading-relaxed text-[#1A1C4B]/65">{{ \Illuminate\Support\Str::limit($svc['description'], 120) }}</p>
                                @endif

                                <div class="mt-auto pt-5 flex items-center justify-between gap-3 text-xs font-bold uppercase tracking-wider">
                                    <span class="text-[#1A1C4B]/55">
                                        @if ($svc['from'])From KES {{ number_format($svc['from']) }}@endif
                                        @if ($svc['from'] && $svc['turnaround']) &middot; @endif
                                        @if ($svc['turnaround']){{ $svc['turnaround'] }}@endif
                                    </span>
                                    <span class="text-[#f97316] group-hover:translate-x-1 transition-transform">View &rarr;</span>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <a href="#pickup" class="{{ $btnPrimary }}">{{ $ctaPrimary }}</a>
                <a href="/services" class="{{ $btnOutline }}">View all services</a>
            </div>
        </div>
    </section>

    {{-- ================= 4. HOW IT WORKS ================= --}}
    <section id="how" class="bg-[#FAF8F5] py-20 md:py-28 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="max-w-2xl">
                <p class="{{ $eyebrow }}">{{ $howEyebrow }}</p>
                <h2 class="mt-3 font-extrabold tracking-[-0.03em] leading-[1.05]" style="{{ $h2Style }}">
                    {{ $howH1 }} <em class="text-[#f97316]">{{ $howH2 }}</em>
                </h2>
                <p class="mt-4 text-base leading-relaxed text-[#1A1C4B]/65">{{ $howDesc }}</p>
            </div>

            <ol class="relative mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                <div class="hidden lg:block absolute top-6 left-[6%] right-[6%] border-t border-dashed border-[#1A1C4B]/25"></div>

                @foreach ($steps as $i => $step)
                    <li class="relative">
                        <div class="relative z-10 w-12 h-12 rounded-full bg-white border border-[#1A1C4B]/20 text-[#1A1C4B] flex items-center justify-center">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $step['icon'] !!}</svg>
                        </div>
                        <p class="mt-5 text-xs font-bold tabular-nums text-[#f97316]">Step {{ $i + 1 }}</p>
                        <h3 class="mt-1 text-xl font-extrabold tracking-tight">{{ $step['t'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-[#1A1C4B]/65">{{ $step['d'] }}</p>
                    </li>
                @endforeach
            </ol>

            {{-- Tracked-stages strip --}}
            <div class="mt-16 rounded-2xl bg-white border border-[#1A1C4B]/10 px-5 sm:px-8 py-6">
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

    {{-- ================= 5. WHY FRESHMARK ================= --}}
    <section class="bg-white py-20 md:py-28">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <p class="{{ $eyebrow }}">{{ $whyEyebrow }}</p>
                <h2 class="mt-3 font-extrabold tracking-[-0.03em] leading-[1.05]" style="{{ $h2Style }}">
                    {{ $whyH1 }} <em class="text-[#f97316]">{{ $whyH2 }}</em>
                </h2>

                <div class="mt-10 space-y-8">
                    @foreach ($whys as $i => $why)
                        <div>
                            <h3 class="text-lg font-extrabold tracking-tight {{ $i === 0 ? 'text-[#f97316]' : '' }}">{{ $i + 1 }}. {{ $why['t'] }}</h3>
                            <p class="mt-2 text-[15px] leading-relaxed text-[#1A1C4B]/70">{{ $why['d'] }}</p>
                        </div>
                    @endforeach
                </div>

                <a href="#pickup" class="{{ $btnPrimary }} mt-10">{{ $ctaPrimary }}</a>
            </div>

            @if ($whyImage)
                <div class="aspect-[4/5] rounded-3xl overflow-hidden bg-[#FAF8F5]">
                    <img src="{{ $whyImage }}" alt="Laundry and dry cleaning care in Kitengela - FreshMark" loading="lazy" decoding="async" class="w-full h-full object-cover">
                </div>
            @else
                <div class="aspect-[4/5] rounded-3xl bg-[#1A1C4B] text-white p-8 sm:p-10 flex flex-col justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-[#f97316]">Pickup &amp; delivery</p>
                    <div>
                        <p class="font-extrabold tracking-[-0.04em] leading-none" style="font-size: clamp(4rem, 12vw, 7rem);">8<span class="text-[#f97316]">km</span></p>
                        <p class="mt-4 text-lg font-bold leading-snug max-w-xs">around Kitengela Town, collected from your door.</p>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ================= 6. CUSTOMER WORDS (real reviews only) ================= --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-[#FAF8F5] py-20 md:py-28">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <p class="{{ $eyebrow }}">{{ $revEyebrow }}</p>
                <h2 class="mt-3 font-extrabold tracking-[-0.03em] leading-[1.05]" style="{{ $h2Style }}">{{ $revHeading }}</h2>

                <div class="mt-12 grid md:grid-cols-3 gap-6">
                    @foreach ($testimonials as $t)
                        <figure class="rounded-2xl bg-white border border-[#1A1C4B]/10 p-6 flex flex-col">
                            <div class="flex gap-0.5 text-[#f97316]" aria-label="{{ (int) $t->rating }} out of 5">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="w-4 h-4 {{ $s <= (int) $t->rating ? 'fill-current' : 'fill-slate-200' }}" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg>
                                @endfor
                            </div>
                            <blockquote class="mt-4 text-lg font-bold leading-snug tracking-tight">&ldquo;{{ \Illuminate\Support\Str::limit($t->comment, 170) }}&rdquo;</blockquote>
                            <figcaption class="mt-auto pt-5 text-sm font-bold">{{ \Illuminate\Support\Str::before(trim($t->name), ' ') }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================= 7. FAQ ================= --}}
    <section id="faq" class="bg-white py-20 md:py-28 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-10 lg:gap-16">
            <div class="lg:col-span-4">
                <p class="{{ $eyebrow }}">{{ $faqEyebrow }}</p>
                <h2 class="mt-3 font-extrabold tracking-[-0.03em] leading-[1.05]" style="{{ $h2Style }}">{{ $faqHeading }}</h2>
                <p class="mt-4 text-base leading-relaxed text-[#1A1C4B]/65">{{ $faqDesc }}</p>
            </div>

            <div class="lg:col-span-8 border-t border-[#1A1C4B]/15" x-data="{ open: 0 }">
                @foreach ($faqs as $i => $faq)
                    <div class="border-b border-[#1A1C4B]/15">
                        <h3>
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="open === {{ $i }}" aria-controls="faq-{{ $i }}"
                                class="w-full flex items-center justify-between gap-6 py-5 text-left">
                                <span class="text-base sm:text-lg font-extrabold tracking-tight">{{ $faq['q'] }}</span>
                                <span class="shrink-0 w-7 h-7 rounded-full border border-[#1A1C4B]/20 flex items-center justify-center text-lg leading-none text-[#f97316]" aria-hidden="true" x-text="open === {{ $i }} ? '−' : '+'">+</span>
                            </button>
                        </h3>
                        <div id="faq-{{ $i }}" x-show="open === {{ $i }}" x-transition.opacity.duration.200ms @if ($i > 0) style="display: none;" @endif>
                            <p class="pb-6 pr-10 text-[15px] leading-relaxed text-[#1A1C4B]/70">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= 8. SUPPORT + FINAL CALL ================= --}}
    <section class="bg-[#1A1C4B] text-white py-20 md:py-28">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <p class="inline-flex items-center gap-2 text-sm font-semibold">
                <span class="w-2 h-2 rounded-full bg-[#f97316]"></span> {{ $ctaBadge }}
            </p>

            <h2 class="mt-5 font-extrabold tracking-[-0.035em] leading-[1] max-w-4xl" style="font-size: clamp(2.4rem, 6vw, 4.8rem);">
                {{ $ctaBefore }} <span class="text-[#f97316]">{{ $ctaHigh }}</span> {{ $ctaAfter }}
            </h2>

            <div class="mt-10 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <a href="#pickup" class="{{ $btnPrimary }}">{{ $ctaPrimary }}</a>
                <a href="/services" class="inline-flex items-center justify-center border-2 border-white/70 text-white hover:bg-white hover:text-[#1A1C4B] font-bold text-[13px] uppercase tracking-[0.1em] px-7 py-[14px] rounded-lg transition-colors">{{ $ctaSecondary }}</a>
            </div>

            <div class="mt-12 pt-8 border-t border-white/15 flex flex-wrap items-center gap-x-10 gap-y-4 text-sm">
                <p class="text-white/60">{{ $ctaSupport }}</p>
                <a href="tel:{{ $phoneTel }}" class="text-lg font-bold hover:text-[#f97316] transition-colors">{{ $phone }}</a>
                <a href="mailto:{{ $email }}" class="text-white/70 hover:text-white transition-colors break-all">{{ $email }}</a>
            </div>
        </div>
    </section>
</div>

<script>
    document.addEventListener('alpine:init', () => {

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

        Alpine.data('bookingWidget', () => ({
            // Keep these in step with the server check in OrderController::storeOnlineOrder (8 km)
            maxRadiusKm: 8,
            shopLat: -1.4706,
            shopLng: 36.9660,
            isCustomer: @json($isCustomer),
            // false = testing mode (PICKUP_GEOFENCE=false in .env): any location is accepted
            geofence: @json($geofence),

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

            get isOutOfZone() { return this.geofence && this.distanceKm !== null && this.distanceKm > this.maxRadiusKm; },
            get canSubmit() {
                if (!this.geofence) return !this.locating;
                return this.distanceKm !== null && !this.isOutOfZone && !this.locating;
            },

            get buttonText() {
                if (this.locating) return 'Checking...';
                if (!this.geofence) return 'Request pickup';
                if (this.distanceKm === null) return 'Verify location';
                if (this.isOutOfZone) return 'Outside zone';
                return 'Request pickup';
            },
            get statusText() {
                if (this.locating) return 'Locating you...';
                if (this.distanceKm === null) return this.geofence ? 'Check coverage' : 'Skip or detect';
                if (this.isOutOfZone) return 'Outside zone (' + this.distanceKm + ' km)';
                return 'In range (' + this.distanceKm + ' km)';
            },
            get dotClass() {
                if (this.locating) return 'bg-[#f97316] animate-pulse';
                if (this.distanceKm === null) return 'bg-slate-300';
                return this.isOutOfZone ? 'bg-red-500' : 'bg-emerald-500';
            },
            get textClass() {
                if (this.distanceKm === null) return 'text-slate-500';
                return this.isOutOfZone ? 'text-red-600' : 'text-[#1A1C4B]';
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
                        this.locationError = this.geofence
                            ? 'Location is off. Enable it in your browser to check if we cover you.'
                            : 'Location is off. You can still continue in testing mode.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            },

            submit() {
                this.formError = '';

                if (this.geofence) {
                    if (this.distanceKm === null) { this.formError = 'Please verify your location first.'; return; }
                    if (this.isOutOfZone) { return; }
                }
                if (!this.pickupDate) { this.formError = 'Please choose a pickup time.'; return; }
                if (new Date(this.pickupDate).getTime() < Date.now() - 60000) { this.formError = 'Please choose a time in the future.'; return; }
                if (!this.pickupAddress.trim()) { this.formError = 'Please enter your pickup address.'; return; }

                const params = new URLSearchParams({
                    date: this.pickupDate,
                    address: this.pickupAddress.trim(),
                });
                // Only send location values when we actually have them
                if (this.userLat !== null) params.set('lat', this.userLat);
                if (this.userLng !== null) params.set('lng', this.userLng);
                if (this.distanceKm !== null) params.set('dist', this.distanceKm);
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