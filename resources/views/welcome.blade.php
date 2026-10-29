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

    $heroEyebrow  = $cfg('hero_eyebrow', 'Laundry & dry cleaning · Kitengela');
    $ctaPrimary   = $cfg('hero_cta_primary_text', 'Request an order');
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

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }

    // Every "Request an order" button goes to the customer dashboard (guests sign in first)
    $orderHref = $isCustomer ? url('/dashboard') : url('/login');

    $promoActive = $cfg('promo_banner_type') === 'active' && $cfg('promo_banner_image');
    $promoImage  = $promoActive ? $resolveUrl($cfg('promo_banner_image')) : null;
    $promoLink   = (string) $cfg('promo_banner_link', '/login');

    /* Services (+ starting price, + photos) */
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

    /* Photos: CMS mosaic first, then service photos */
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

    $heroPhotos  = array_slice($photos, 0, 3);
    $stripPhotos = count($photos) >= 5 ? $photos : [];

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

    /* ---- Editable text blocks (CMS keys, with defaults) ---- */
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
    $svDesc    = $cfg('services_description', 'Everything you wear or sleep on, cleaned with care and returned to your door.');

    $howEyebrow = $cfg('how_eyebrow', 'How it works');
    $howH1      = $cfg('how_heading_1', 'How FreshMark');
    $howH2      = $cfg('how_heading_2', 'works');
    $howDesc    = $cfg('how_description', 'Four simple steps. You choose the time, we do the heavy lifting.');

    $stepDefaults = [
        ['Request',            'Choose your garments, a pickup time and your address from your dashboard.',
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

    // Same stages the customer dashboard shows for online orders
    $stages = ['Requested', 'Picked up', 'Washing', 'Drying', 'Ironing', 'Ready'];

    $whyEyebrow = $cfg('why_eyebrow', 'Why FreshMark');
    $whyH1      = $cfg('why_heading_1', '3 reasons to choose');
    $whyH2      = $cfg('why_heading_2', 'FreshMark');
    $whyDefaults = [
        ['Tracked, not guessed', 'Every order moves through clear stages. Follow it from your dashboard and get a message the moment it is ready.'],
        ['Pickup and delivery in Kitengela', 'We collect from customers within 8 km of Kitengela Town. Outside the zone? Drop your garments at our store and we handle the rest.'],
        ['Points that pay you back', 'Earn loyalty points on paid orders and redeem them once your balance reaches KES 200. Invite friends and earn bonus points when they join.'],
    ];
    $whyIcons = [
        '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    ];
    $whys = [];
    foreach ($whyDefaults as $i => [$dt, $dd]) {
        $n = $i + 1;
        $whys[] = ['t' => $cfg("why_{$n}_title", $dt), 'd' => $cfg("why_{$n}_text", $dd), 'icon' => $whyIcons[$i]];
    }

    $revEyebrow = $cfg('reviews_eyebrow', 'Customer words');
    $revHeading = $cfg('reviews_heading', 'What Kitengela says about us');

    $serviceNames = collect($serviceRows)->pluck('name')->map(fn ($n) => mb_strtolower($n))->implode(', ');

    $faqDefaults = [
        ['Do you offer laundry pickup and delivery in Kitengela?',
         'Yes. We collect and deliver within 8 km of Kitengela Town. Request an order from your dashboard, choose a time and address, and our rider comes to your door.'],
        ['Which laundry and dry cleaning services do you offer?',
         'We offer ' . $serviceNames . '. Open the services page for the full list with starting prices and turnaround times.'],
        ['How can I track my laundry?',
         'Online orders move through Requested, Picked up, Washing, Drying, Ironing and Ready. Sign in to your dashboard to follow it, and we message you the moment it is ready.'],
        ['What if I live outside your pickup zone?',
         'You are welcome to drop your garments at our store in Kitengela, and we will take care of the rest.'],
        ['How can I pay?',
         'You can pay on delivery or pickup with M-Pesa, cash or card.'],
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

    $ctaBadge   = $cfg('cta_badge', 'Pickup & delivery in Kitengela');
    $ctaBefore  = $cfg('cta_heading_before', 'Fresh laundry is one');
    $ctaHigh    = $cfg('cta_heading_highlight', 'request');
    $ctaAfter   = $cfg('cta_heading_after', 'away.');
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

    /* ---- Look and feel: one place to change the palette ----
       navy  #14163F  text and the dark closing section
       aqua  #0B8DB5 / #0EA5C6 accents, soft tints for backgrounds
       orange #F97316 only on the main action buttons                */
    $eyebrow    = 'inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $h2Class    = 'font-extrabold tracking-[-0.025em] leading-[1.08] text-[#14163F]';
    $h2Style    = 'font-size: clamp(1.75rem, 5.4vw, 3rem);';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-full bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold shadow-[0_10px_24px_-10px_rgba(249,115,22,0.7)] transition';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-full bg-white border border-[#14163F]/15 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';

    $bubbles = [
        [6, 18, 14, 0, 0], [14, 46, 19, 3, 0], [24, 12, 11, 6, 1], [33, 30, 16, 1, 0],
        [44, 60, 22, 8, 1], [53, 16, 12, 4, 1], [63, 38, 18, 2, 0], [72, 22, 13, 7, 1],
        [81, 54, 21, 5, 0], [88, 14, 10, 9, 1], [93, 34, 17, 0, 1], [3, 40, 20, 10, 1],
    ];
    $bubblesSmall = [[10, 26, 15, 0, 0], [28, 14, 12, 4, 1], [50, 44, 20, 2, 0], [68, 18, 13, 6, 1], [84, 34, 17, 1, 0], [95, 12, 11, 8, 1]];

    $wave = fn (string $fill, string $class = '') =>
        '<div class="fm-wave-wrap ' . $class . '" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $tints = ['#E6F6FB', '#E8F7F1', '#FFF4E5', '#EEF0FB'];
    $drop  = '<path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/>';
@endphp

<x-slot name="head">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="theme-color" content="#EAF8FD">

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

    /* ---- Bubbles ---- */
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
        50%  { transform: translate3d(14px, calc(var(--rise, -720px) * .5), 0) scale(1); }
        90%  { opacity: .6; }
        100% { transform: translate3d(-8px, var(--rise, -720px), 0) scale(1.05); opacity: 0; }
    }

    /* ---- Waves ---- */
    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(28px, 5vw, 64px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }

    /* ---- Floating chip and photo drift ---- */
    .fm-float   { animation: fmFloat 6s ease-in-out infinite; }
    .fm-float-2 { animation: fmFloat 7.5s ease-in-out -2s infinite; }
    @keyframes fmFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

    /* ---- Gallery strip ---- */
    .fm-marquee { animation: fmMarquee 48s linear infinite; width: max-content; }
    .fm-strip:hover .fm-marquee { animation-play-state: paused; }
    @keyframes fmMarquee { to { transform: translateX(-50%); } }

    /* ---- Horizontal slider ---- */
    .fm-noscroll { scrollbar-width: none; -ms-overflow-style: none; }
    .fm-noscroll::-webkit-scrollbar { display: none; }

    /* ---- Scroll reveal (only hides content when JS is running) ---- */
    .fm-js [data-reveal] { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; transition-delay: var(--rd, 0ms); }
    .fm-js [data-reveal].is-in { opacity: 1; transform: none; }

    /* ---- Order tracker strip (12s loop, 2s per stage) ---- */
    .fm-stage { --i: 0; }
    .fm-stage-dot   { background: #cbd5e1; animation: fmDot 12s infinite; animation-delay: calc(var(--i) * 2s); }
    .fm-stage-label { opacity: .5; animation: fmLabel 12s infinite; animation-delay: calc(var(--i) * 2s); }
    .fm-line-fill   { animation: fmFill 12s linear infinite; }
    @keyframes fmDot   { 0%, 15% { background: #0EA5C6; transform: scale(1.5); box-shadow: 0 0 0 6px rgba(14,165,198,.18); } 16.7%, 100% { background: #cbd5e1; transform: scale(1); box-shadow: none; } }
    @keyframes fmLabel { 0%, 15% { opacity: 1; } 16.7%, 100% { opacity: .5; } }
    @keyframes fmFill  { 0% { width: 0; opacity: 1; } 83.3% { width: 100%; opacity: 1; } 97% { width: 100%; opacity: 1; } 100% { width: 100%; opacity: 0; } }

    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave, .fm-float, .fm-float-2, .fm-marquee, .fm-stage-dot, .fm-stage-label, .fm-line-fill { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-js [data-reveal] { opacity: 1; transform: none; transition: none; }
        .fm-stage-label { opacity: 1; }
        .fm-line-fill { display: none; }
    }
</style>

<script>document.documentElement.classList.add('fm-js');</script>

<div class="w-full overflow-x-clip text-[#14163F] antialiased" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ================= PROMO POPUP (60s, once per visit) ================= --}}
    @if ($promoImage)
        <div x-data="promoModal()" x-cloak>
            <div x-show="show" style="display: none;" @keydown.escape.window="close()"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-[#14163F]/80 p-4">
                <div class="relative w-full max-w-[480px] aspect-square bg-white shadow-2xl rounded-2xl overflow-hidden">
                    <button type="button" @click="close()" aria-label="Close promotion"
                        class="absolute top-3 right-3 z-10 w-10 h-10 rounded-full bg-[#14163F] text-white text-xl leading-none hover:bg-[#0B8DB5] transition-colors">&times;</button>
                    <a href="{{ $promoLink }}" @click="close()" class="block w-full h-full">
                        <img src="{{ $promoImage }}" alt="Special promotion" class="w-full h-full object-cover">
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= 1. HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#E6F7FC] via-[#F2FBFE] to-white">

        {{-- Bubbles --}}
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}"
                    style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -760px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 pt-10 sm:pt-16 pb-24 sm:pb-32 grid lg:grid-cols-2 gap-10 lg:gap-14 items-center">

            {{-- Copy --}}
            <div class="text-center lg:text-left">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/80 border border-[#BFE6F2] px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#0B7A9E]">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $drop !!}</svg>
                    {{ $heroEyebrow }}
                </p>

                <h1 class="mt-5 font-extrabold tracking-[-0.03em] leading-[1.04] text-[#14163F]" style="font-size: clamp(2.3rem, 9vw, 4.3rem);">
                    @if ($heading1 !== '')<span class="block">{{ $heading1 }}</span>@endif
                    @if ($heading2 !== '')<span class="block text-[#0B8DB5]">{{ $heading2 }}</span>@endif
                </h1>

                <p class="mt-5 mx-auto lg:mx-0 max-w-xl text-base sm:text-lg leading-relaxed text-[#14163F]/70">{{ $heroText }}</p>

                <div class="mt-8 flex flex-col sm:flex-row gap-3 sm:justify-center lg:justify-start">
                    <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">
                        {{ $ctaPrimary }}
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <a href="#services" class="{{ $btnGhost }}">{{ $ctaSecondary }}</a>
                </div>

                <ul class="mt-8 flex flex-wrap justify-center lg:justify-start gap-x-6 gap-y-2 text-[13px] font-medium text-[#14163F]/70">
                    @if ($ratingAvg)
                        <li class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[#0EA5C6]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            {{ number_format($ratingAvg, 1) }} from {{ number_format($ratingCount) }} {{ \Illuminate\Support\Str::plural('review', $ratingCount) }}
                        </li>
                    @endif
                    <li class="inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#0EA5C6]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Pickup and delivery
                    </li>
                    <li class="inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#0EA5C6]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Live order tracking
                    </li>
                </ul>
            </div>

            {{-- Visual --}}
            <div class="relative mx-auto w-full max-w-sm sm:max-w-md lg:max-w-none px-2 sm:px-0">
                {{-- splash blob --}}
                <svg class="absolute -inset-6 sm:-inset-10 w-[calc(100%+3rem)] sm:w-[calc(100%+5rem)] h-[calc(100%+3rem)] sm:h-[calc(100%+5rem)] text-[#CDEEF7]" viewBox="0 0 400 400" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" opacity=".65" d="M63 140c30-70 120-96 188-70 70 27 112 100 84 170-26 66-96 112-170 104C99 337 22 302 20 235c-1-40 25-62 43-95z"/>
                </svg>

                @if (count($heroPhotos) > 0)
                    <div class="relative aspect-[5/4] sm:aspect-[4/4.4] overflow-hidden bg-white shadow-[0_30px_60px_-30px_rgba(11,141,181,0.55)] rounded-[2rem_2rem_2rem_5rem] ring-4 ring-white">
                        <img src="{{ $heroPhotos[0]['src'] }}" alt="{{ $heroPhotos[0]['alt'] }}" fetchpriority="high" decoding="async" class="w-full h-full object-cover">
                    </div>

                    @if (isset($heroPhotos[1]))
                        <div class="fm-float absolute -bottom-5 -left-1 sm:-left-6 w-24 h-24 sm:w-32 sm:h-32 rounded-full overflow-hidden ring-4 ring-white shadow-xl bg-white">
                            <img src="{{ $heroPhotos[1]['src'] }}" alt="{{ $heroPhotos[1]['alt'] }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        </div>
                    @endif
                    @if (isset($heroPhotos[2]))
                        <div class="fm-float-2 absolute -top-4 -right-1 sm:-right-5 w-20 h-20 sm:w-24 sm:h-24 rounded-full overflow-hidden ring-4 ring-white shadow-xl bg-white">
                            <img src="{{ $heroPhotos[2]['src'] }}" alt="{{ $heroPhotos[2]['alt'] }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        </div>
                    @endif
                @else
                    {{-- Illustration shown until photos are uploaded in the admin --}}
                    <svg class="relative w-full h-auto" viewBox="0 0 400 400" role="img" aria-label="Washing machine with soap bubbles">
                        <defs>
                            <clipPath id="fmDrum"><circle cx="200" cy="215" r="58"/></clipPath>
                            <linearGradient id="fmWater" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7DD3F0"/><stop offset="1" stop-color="#0EA5C6"/></linearGradient>
                        </defs>
                        <rect x="105" y="60" width="190" height="270" rx="26" fill="#fff" stroke="#BFE6F2" stroke-width="3"/>
                        <rect x="105" y="60" width="190" height="52" rx="26" fill="#F2FBFE" stroke="#BFE6F2" stroke-width="3"/>
                        <circle cx="140" cy="86" r="7" fill="#0EA5C6"/><circle cx="165" cy="86" r="7" fill="#CDEEF7"/>
                        <rect x="215" y="79" width="62" height="14" rx="7" fill="#CDEEF7"/>
                        <circle cx="200" cy="215" r="74" fill="#F2FBFE" stroke="#BFE6F2" stroke-width="3"/>
                        <circle cx="200" cy="215" r="58" fill="#E6F7FC"/>
                        <g clip-path="url(#fmDrum)">
                            <path fill="url(#fmWater)" opacity=".85" d="M130 215c18-12 34 12 52 0s34 12 52 0 34 12 52 0v70h-156z">
                                <animateTransform attributeName="transform" type="translate" values="0 0;-26 0;0 0" dur="5s" repeatCount="indefinite"/>
                            </path>
                        </g>
                        <circle cx="200" cy="215" r="58" fill="none" stroke="#BFE6F2" stroke-width="4"/>
                        <circle cx="318" cy="130" r="22" fill="#fff" stroke="#BFE6F2" stroke-width="3"/><circle cx="310" cy="122" r="5" fill="#E6F7FC"/>
                        <circle cx="338" cy="190" r="13" fill="#fff" stroke="#BFE6F2" stroke-width="3"/>
                        <circle cx="76" cy="170" r="17" fill="#fff" stroke="#BFE6F2" stroke-width="3"/><circle cx="71" cy="165" r="4" fill="#E6F7FC"/>
                        <circle cx="92" cy="250" r="10" fill="#fff" stroke="#BFE6F2" stroke-width="3"/>
                    </svg>
                @endif

                {{-- status chip --}}
                <div class="fm-float absolute -bottom-6 right-0 sm:-right-4 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-[0_18px_40px_-18px_rgba(20,22,63,0.4)] border border-[#E3F3F9]">
                    <span class="relative flex w-9 h-9 items-center justify-center rounded-full bg-[#E6F7FC] text-[#0B8DB5]">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $drop !!}</svg>
                    </span>
                    <span class="leading-tight">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#14163F]/50">Your order</span>
                        <span class="block text-sm font-bold text-[#14163F]">Fresh and tracked</span>
                    </span>
                </div>
            </div>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#ffffff') !!}</div>
    </section>

    {{-- ================= 2. TRUST NUMBERS ================= --}}
    <section class="bg-white">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 pt-4 pb-14 sm:pb-20" data-reveal>
            <h2 class="text-center text-base sm:text-lg font-semibold text-[#14163F]/70">{{ $trustHeading }}</h2>
            <dl class="mt-8 grid grid-cols-3 divide-x divide-[#14163F]/10 text-center">
                @foreach ($stats as $stat)
                    <div class="px-2 sm:px-6">
                        <dd class="font-extrabold tracking-[-0.03em] leading-none tabular-nums text-[#14163F]" style="font-size: clamp(1.9rem, 7vw, 3.4rem);" x-data="animatedNumber({{ $stat['value'] }})">
                            <span x-text="value">{{ $stat['value'] }}</span><span class="text-[#0EA5C6]">+</span>
                        </dd>
                        <dt class="mt-2 text-[11px] sm:text-xs font-semibold uppercase tracking-[0.12em] text-[#14163F]/50">{{ $stat['label'] }}</dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= 3. SERVICES (horizontal slider) ================= --}}
    <section id="services" class="bg-[#F4FBFD] py-16 sm:py-24 scroll-mt-16" x-data="slider()">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
                <div class="max-w-2xl">
                    <p class="{{ $eyebrow }}">{{ $svEyebrow }}</p>
                    <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                        <span class="text-[#0B8DB5]">{{ $svHigh }}</span> {{ $svRest }}
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">{{ $svDesc }}</p>
                </div>

                <div class="hidden sm:flex items-center gap-2">
                    <button type="button" @click="go(-1)" :disabled="!canPrev" aria-label="Previous services"
                        class="w-11 h-11 rounded-full border border-[#14163F]/15 bg-white flex items-center justify-center text-[#14163F] hover:border-[#0EA5C6] disabled:opacity-35 disabled:cursor-not-allowed transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" @click="go(1)" :disabled="!canNext" aria-label="Next services"
                        class="w-11 h-11 rounded-full border border-[#14163F]/15 bg-white flex items-center justify-center text-[#14163F] hover:border-[#0EA5C6] disabled:opacity-35 disabled:cursor-not-allowed transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Track bleeds to the screen edge on phones so the next card peeks in --}}
        <div class="mt-8 sm:mt-10 max-w-6xl mx-auto sm:px-8">
            <ul x-ref="track" @scroll.passive="update()"
                class="fm-noscroll flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth px-5 sm:px-0 scroll-px-5 pb-2">
                @foreach ($serviceRows as $i => $svc)
                    <li data-card class="snap-start shrink-0 w-[80%] sm:w-[calc(50%-8px)] lg:w-[calc(33.333%-11px)]">
                        <a href="{{ $svc['id'] ? '/service?id=' . $svc['id'] : '/services' }}"
                            class="group h-full flex flex-col rounded-3xl bg-white border border-[#DDEFF6] overflow-hidden shadow-[0_14px_34px_-24px_rgba(11,141,181,0.45)] hover:-translate-y-1 hover:shadow-[0_22px_44px_-22px_rgba(11,141,181,0.55)] transition duration-300">

                            <div class="relative aspect-[4/3] overflow-hidden">
                                @if ($svc['image'])
                                    <img src="{{ $svc['image'] }}" alt="{{ $svc['name'] }} in Kitengela" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                @else
                                    <div class="relative w-full h-full overflow-hidden" style="background: {{ $tints[$i % 4] }};">
                                        <span class="absolute -right-8 -top-8 w-40 h-40 rounded-full border-[14px] border-white/70"></span>
                                        <span class="absolute right-10 bottom-6 w-16 h-16 rounded-full border-[8px] border-white/80"></span>
                                        <span class="absolute left-6 top-6 w-9 h-9 rounded-full bg-white/70"></span>
                                        <span class="absolute left-6 bottom-5 text-5xl font-extrabold tabular-nums text-[#14163F]/80">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 flex flex-col p-5 sm:p-6">
                                <h3 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#14163F]">{{ $svc['name'] }}</h3>
                                @if ($svc['description'])
                                    <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65 line-clamp-3">{{ \Illuminate\Support\Str::limit($svc['description'], 130) }}</p>
                                @endif

                                <div class="mt-auto pt-5 flex items-center justify-between gap-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($svc['from'])
                                            <span class="rounded-full bg-[#E6F7FC] px-3 py-1 text-xs font-semibold text-[#0B7A9E]">From KES {{ number_format($svc['from']) }}</span>
                                        @endif
                                        @if ($svc['turnaround'])
                                            <span class="rounded-full bg-[#F1F3F9] px-3 py-1 text-xs font-semibold text-[#14163F]/65">{{ $svc['turnaround'] }}</span>
                                        @endif
                                    </div>
                                    <span class="shrink-0 w-9 h-9 rounded-full bg-[#14163F] text-white flex items-center justify-center group-hover:bg-[#0B8DB5] transition-colors" aria-hidden="true">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6 px-5 sm:px-0 flex items-center gap-5">
                <div class="relative flex-1 h-1 rounded-full bg-[#14163F]/10 overflow-hidden" aria-hidden="true">
                    <span class="absolute inset-y-0 w-1/3 rounded-full bg-[#0EA5C6] transition-[left] duration-150" :style="'left:' + (progress * 66.66) + '%'"></span>
                </div>
                <a href="/services" class="shrink-0 text-sm font-semibold text-[#14163F] border-b-2 border-[#0EA5C6] pb-0.5 hover:text-[#0B8DB5] transition-colors">All services &amp; prices</a>
            </div>
        </div>

        <div class="max-w-6xl mx-auto px-5 sm:px-8 mt-10 flex" data-reveal>
            <a href="{{ $orderHref }}" class="{{ $btnPrimary }} w-full sm:w-auto">{{ $ctaPrimary }}</a>
        </div>
    </section>

    {{-- ================= GALLERY STRIP (from the admin photo list, 5+ photos) ================= --}}
    @if (count($stripPhotos) > 0)
        <section class="bg-white py-10 sm:py-14 fm-strip overflow-hidden" aria-label="Photo gallery">
            <div class="fm-marquee flex gap-3 sm:gap-4">
                @foreach ([1, 2] as $copy)
                    @foreach ($stripPhotos as $p)
                        <div class="shrink-0 w-40 h-28 sm:w-60 sm:h-40 rounded-2xl overflow-hidden bg-[#E6F7FC]" @if ($copy === 2) aria-hidden="true" @endif>
                            <img src="{{ $p['src'] }}" alt="{{ $copy === 1 ? $p['alt'] : '' }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        </div>
                    @endforeach
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= 4. HOW IT WORKS ================= --}}
    <section id="how" class="bg-white py-16 sm:py-24 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="max-w-2xl" data-reveal>
                <p class="{{ $eyebrow }}">{{ $howEyebrow }}</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                    {{ $howH1 }} <span class="text-[#0B8DB5]">{{ $howH2 }}</span>
                </h2>
                <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">{{ $howDesc }}</p>
            </div>

            {{-- Vertical timeline on phones, four columns on desktop --}}
            <ol class="relative mt-12 grid gap-8 lg:grid-cols-4 lg:gap-6">
                <span class="lg:hidden absolute left-6 top-6 bottom-6 w-px bg-gradient-to-b from-[#BFE6F2] to-transparent" aria-hidden="true"></span>
                <span class="hidden lg:block absolute top-6 left-[6%] right-[6%] border-t border-dashed border-[#0EA5C6]/40" aria-hidden="true"></span>

                @foreach ($steps as $i => $step)
                    <li class="relative flex lg:block gap-5" data-reveal style="--rd: {{ $i * 90 }}ms;">
                        <div class="relative z-10 shrink-0 w-12 h-12 rounded-full bg-[#E6F7FC] border-4 border-white shadow-[0_8px_20px_-10px_rgba(11,141,181,0.6)] text-[#0B8DB5] flex items-center justify-center">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $step['icon'] !!}</svg>
                        </div>
                        <div class="lg:mt-5">
                            <p class="text-xs font-semibold tabular-nums text-[#0B7A9E]">Step {{ $i + 1 }}</p>
                            <h3 class="mt-1 text-lg sm:text-xl font-extrabold tracking-tight text-[#14163F]">{{ $step['t'] }}</h3>
                            <p class="mt-1.5 text-[15px] leading-relaxed text-[#14163F]/65">{{ $step['d'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            {{-- Tracked-stages strip --}}
            <div class="mt-14 rounded-3xl bg-[#F4FBFD] border border-[#DDEFF6] px-4 sm:px-8 py-6 sm:py-7" data-reveal>
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 mb-7">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#0B7A9E]">Every order, tracked</p>
                    <a href="{{ $orderHref }}" class="text-sm font-semibold text-[#14163F] hover:text-[#0B8DB5] transition-colors">Follow yours in your dashboard &rarr;</a>
                </div>

                <ol class="relative grid grid-cols-6">
                    <div class="absolute top-[5px] left-[8.333%] right-[8.333%] h-px bg-[#14163F]/15" aria-hidden="true">
                        <span class="fm-line-fill block h-px bg-[#0EA5C6]" style="width: 0;"></span>
                    </div>

                    @foreach ($stages as $i => $stage)
                        <li class="fm-stage relative flex flex-col items-center text-center" style="--i: {{ $i }};">
                            <span class="fm-stage-dot relative w-[11px] h-[11px] rounded-full"></span>
                            <span class="fm-stage-label mt-3 text-[10px] sm:text-sm font-semibold leading-tight">{{ $stage }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- ================= 5. WHY FRESHMARK ================= --}}
    <section class="bg-[#F4FBFD] py-16 sm:py-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">

            @if ($whyImage)
                <div class="relative order-first" data-reveal>
                    <span class="absolute -left-3 -bottom-3 w-full h-full rounded-[2rem] bg-[#CDEEF7]" aria-hidden="true"></span>
                    <div class="relative aspect-[5/4] sm:aspect-[4/3] lg:aspect-[4/5] rounded-[2rem] overflow-hidden bg-white ring-4 ring-white">
                        <img src="{{ $whyImage }}" alt="Laundry and dry cleaning care in Kitengela - FreshMark" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    </div>
                </div>
            @else
                <div class="relative order-first rounded-[2rem] bg-[#14163F] text-white p-8 sm:p-10 min-h-[260px] lg:min-h-[420px] flex flex-col justify-between overflow-hidden" data-reveal>
                    @foreach ($bubblesSmall as [$bx, $bs, $bd, $bl, $extra])
                        <span class="fm-bubble" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -440px; animation-delay: -{{ $bl }}s; opacity: .8;"></span>
                    @endforeach
                    <p class="relative text-[11px] font-semibold uppercase tracking-[0.2em] text-[#7DD3F0]">Pickup &amp; delivery</p>
                    <div class="relative">
                        <p class="font-extrabold tracking-[-0.04em] leading-none" style="font-size: clamp(3.6rem, 14vw, 6.5rem);">8<span class="text-[#7DD3F0]">km</span></p>
                        <p class="mt-3 text-lg font-semibold leading-snug max-w-xs">around Kitengela Town, collected from your door.</p>
                    </div>
                </div>
            @endif

            <div data-reveal style="--rd: 120ms;">
                <p class="{{ $eyebrow }}">{{ $whyEyebrow }}</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                    {{ $whyH1 }} <span class="text-[#0B8DB5]">{{ $whyH2 }}</span>
                </h2>

                <div class="mt-8 space-y-6">
                    @foreach ($whys as $why)
                        <div class="flex gap-4">
                            <span class="shrink-0 w-11 h-11 rounded-2xl bg-white border border-[#DDEFF6] text-[#0B8DB5] flex items-center justify-center shadow-sm">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $why['icon'] !!}</svg>
                            </span>
                            <div>
                                <h3 class="text-base sm:text-lg font-bold tracking-tight text-[#14163F]">{{ $why['t'] }}</h3>
                                <p class="mt-1 text-[15px] leading-relaxed text-[#14163F]/65">{{ $why['d'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a href="{{ $orderHref }}" class="{{ $btnPrimary }} mt-9 w-full sm:w-auto">{{ $ctaPrimary }}</a>
            </div>
        </div>
    </section>

    {{-- ================= 6. CUSTOMER WORDS (real reviews only) ================= --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-white py-16 sm:py-24">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <div data-reveal>
                    <p class="{{ $eyebrow }}">{{ $revEyebrow }}</p>
                    <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">{{ $revHeading }}</h2>
                </div>

                <div class="fm-noscroll mt-10 -mx-5 px-5 sm:mx-0 sm:px-0 flex md:grid md:grid-cols-3 gap-4 sm:gap-6 overflow-x-auto md:overflow-visible snap-x snap-mandatory scroll-px-5">
                    @foreach ($testimonials as $t)
                        <figure class="snap-start shrink-0 w-[84%] sm:w-[60%] md:w-auto rounded-3xl bg-[#F4FBFD] border border-[#DDEFF6] p-6 flex flex-col" data-reveal style="--rd: {{ $loop->index * 90 }}ms;">
                            <div class="flex gap-0.5 text-[#0EA5C6]" aria-label="{{ (int) $t->rating }} out of 5">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="w-4 h-4 {{ $s <= (int) $t->rating ? 'fill-current' : 'fill-slate-200' }}" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg>
                                @endfor
                            </div>
                            <blockquote class="mt-4 text-[17px] font-semibold leading-snug tracking-tight text-[#14163F]">&ldquo;{{ \Illuminate\Support\Str::limit($t->comment, 170) }}&rdquo;</blockquote>
                            <figcaption class="mt-auto pt-5 flex items-center gap-3 text-sm font-semibold text-[#14163F]">
                                <span class="w-8 h-8 rounded-full bg-white border border-[#DDEFF6] flex items-center justify-center text-xs text-[#0B8DB5]">{{ mb_strtoupper(mb_substr(trim($t->name), 0, 1)) }}</span>
                                {{ \Illuminate\Support\Str::before(trim($t->name), ' ') }}
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================= 7. FAQ ================= --}}
    <section id="faq" class="bg-white {{ $testimonials->isNotEmpty() ? 'pb-16 sm:pb-24' : 'py-16 sm:py-24' }} scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-8 lg:gap-16">
            <div class="lg:col-span-4" data-reveal>
                <p class="{{ $eyebrow }}">{{ $faqEyebrow }}</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">{{ $faqHeading }}</h2>
                <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">{{ $faqDesc }}</p>
            </div>

            <div class="lg:col-span-8 space-y-3" x-data="{ open: 0 }">
                @foreach ($faqs as $i => $faq)
                    <div class="rounded-2xl border transition-colors" :class="open === {{ $i }} ? 'bg-[#F4FBFD] border-[#BFE6F2]' : 'bg-white border-[#14163F]/10'" data-reveal style="--rd: {{ $i * 50 }}ms;">
                        <h3>
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="open === {{ $i }}" aria-controls="faq-{{ $i }}"
                                class="w-full flex items-center justify-between gap-4 px-5 py-4 min-h-[56px] text-left">
                                <span class="text-[15px] sm:text-base font-bold tracking-tight text-[#14163F]">{{ $faq['q'] }}</span>
                                <span class="shrink-0 w-7 h-7 rounded-full bg-white border border-[#14163F]/10 flex items-center justify-center text-[#0B8DB5] transition-transform duration-300" :class="open === {{ $i }} ? 'rotate-45' : ''" aria-hidden="true">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                                </span>
                            </button>
                        </h3>
                        <div id="faq-{{ $i }}" x-show="open === {{ $i }}" x-collapse.duration.250ms @if ($i > 0) style="display: none;" @endif>
                            <p class="px-5 pb-5 pr-12 text-[15px] leading-relaxed text-[#14163F]/70">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= 8. FINAL CALL ================= --}}
    <section class="relative overflow-hidden bg-[#14163F] text-white">
        <div class="absolute top-0 inset-x-0 rotate-180">{!! $wave('#ffffff') !!}</div>

        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubblesSmall as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -560px; animation-delay: -{{ $bl }}s; opacity: .55;"></span>
            @endforeach
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 pt-24 sm:pt-32 pb-16 sm:pb-24" data-reveal>
            <p class="inline-flex items-center gap-2 text-sm font-semibold text-[#9FDDF0]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $drop !!}</svg> {{ $ctaBadge }}
            </p>

            <h2 class="mt-5 font-extrabold tracking-[-0.03em] leading-[1.05] max-w-3xl" style="font-size: clamp(2.1rem, 7.5vw, 4.4rem);">
                {{ $ctaBefore }} <span class="text-[#7DD3F0]">{{ $ctaHigh }}</span> {{ $ctaAfter }}
            </h2>

            <div class="mt-9 flex flex-col sm:flex-row gap-3">
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">{{ $ctaPrimary }}</a>
                <a href="/services" class="inline-flex items-center justify-center h-12 px-7 rounded-full border border-white/35 hover:bg-white hover:text-[#14163F] text-white text-sm font-semibold transition">{{ $ctaSecondary }}</a>
            </div>

            <div class="mt-12 pt-8 border-t border-white/15 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-x-10 gap-y-3 text-sm">
                <p class="text-white/60">{{ $ctaSupport }}</p>
                <a href="tel:{{ $phoneTel }}" class="text-lg font-bold hover:text-[#7DD3F0] transition-colors">{{ $phone }}</a>
                <a href="mailto:{{ $email }}" class="text-white/75 hover:text-white transition-colors break-all">{{ $email }}</a>
            </div>
        </div>
    </section>
</div>

<script>
    // Fade sections in as they scroll into view
    (function () {
        var items = document.querySelectorAll('[data-reveal]');
        if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            items.forEach(function (el) { el.classList.add('is-in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(function (el) { io.observe(el); });
    })();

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

        // Horizontal services slider (swipe on phones, arrows on larger screens)
        Alpine.data('slider', () => ({
            canPrev: false,
            canNext: true,
            progress: 0,
            init() {
                this.$nextTick(() => this.update());
                window.addEventListener('resize', () => this.update());
            },
            update() {
                const el = this.$refs.track;
                if (!el) return;
                const max = el.scrollWidth - el.clientWidth;
                this.canPrev = el.scrollLeft > 4;
                this.canNext = el.scrollLeft < max - 4;
                this.progress = max > 0 ? Math.min(1, Math.max(0, el.scrollLeft / max)) : 0;
            },
            go(dir) {
                const el = this.$refs.track;
                const card = el.querySelector('[data-card]');
                const step = card ? card.offsetWidth + 16 : 300;
                el.scrollBy({ left: dir * step, behavior: 'smooth' });
            }
        }));

        // Count-up numbers (start when scrolled into view)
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