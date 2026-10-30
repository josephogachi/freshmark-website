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

    /* Photos for the hero mosaic: admin photo list first, then service photos */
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

    // Mosaic tiles: photos with calm brand word tiles between them
    $brandTiles = [
        ['Pressed',   'bg-[#14163F] text-white'],
        ['Folded',    'bg-[#CDEEF7] text-[#14163F]'],
        ['Delivered', 'bg-white text-[#14163F] border border-[#BFE6F2]'],
        ['Tracked',   'bg-[#0B8DB5] text-white'],
        ['Fresh',     'bg-[#E6F7FC] text-[#14163F]'],
        ['Kitengela', 'bg-[#14163F] text-white'],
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
    while (count($tiles) < 12) {
        $bt = $brandTiles[$b % count($brandTiles)];
        $tiles[] = ['type' => 'brand', 'text' => $bt[0], 'cls' => $bt[1]];
        $b++;
    }
    $mosaicCols = [[], [], [], []];
    foreach ($tiles as $i => $tile) $mosaicCols[$i % 4][] = $tile;
    $mosaicSpeeds  = [46, 60, 52, 66];
    $mosaicAspects = ['aspect-[4/3]', 'aspect-square', 'aspect-[3/2]', 'aspect-[5/4]'];

    $whyImage = $resolveUrl($cfg('why_image')) ?: ($photos[1]['src'] ?? ($photos[0]['src'] ?? null));

    /* Reviews (real ones only) */
    $ratingAvg = null;
    $ratingCount = 0;
    $testimonials = collect([]);
    try {
        $ratingCount = \Illuminate\Support\Facades\DB::table('reviews')->count();
        if ($ratingCount > 0) {
            $ratingAvg = round((float) \Illuminate\Support\Facades\DB::table('reviews')->avg('rating'), 1);

            $cols = ['reviews.id', 'reviews.rating', 'reviews.comment', 'reviews.created_at', 'customers.name'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('customers', 'avatar')) {
                $cols[] = 'customers.avatar';
            }

            $testimonials = \Illuminate\Support\Facades\DB::table('reviews')
                ->join('customers', 'customers.id', '=', 'reviews.customer_id')
                ->whereNotNull('reviews.comment')
                ->where('reviews.comment', '!=', '')
                ->where('reviews.rating', '>=', 4)
                ->orderByDesc('reviews.created_at')
                ->limit(6)
                ->select($cols)
                ->get();
        }
    } catch (\Throwable $e) {
        \Log::error('Homepage reviews load failed: ' . $e->getMessage());
    }
    $reviewCount = $testimonials->count();

    // Photos you drop into public/images/reviewers/ (optional)
    $avatarPool = [];
    try {
        foreach (glob(public_path('images/reviewers/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) ?: [] as $f) {
            $avatarPool[] = asset('images/reviewers/' . basename($f));
        }
        sort($avatarPool);
    } catch (\Throwable $e) {
        $avatarPool = [];
    }

    $reviewCards = $testimonials->map(function ($t) use ($avatarPool, $resolveUrl) {
        $photo = $resolveUrl($t->avatar ?? null);
        if (! $photo && count($avatarPool)) {
            $photo = $avatarPool[abs(crc32((string) $t->id)) % count($avatarPool)];
        }
        return [
            'name'    => \Illuminate\Support\Str::before(trim($t->name), ' '),
            'initial' => mb_strtoupper(mb_substr(trim($t->name), 0, 1)),
            'rating'  => max(0, min(5, (int) $t->rating)),
            'text'    => \Illuminate\Support\Str::limit(trim($t->comment), 110),
            'photo'   => $photo,
        ];
    })->values();

    /* ---- Editable text blocks (CMS keys, with defaults) ---- */
    $trustHeading = $cfg('trust_heading', 'Trusted by families and businesses in Kitengela');
    $statDefaults = [[2, 'Years in business'], [500, 'Customers served'], [900, 'Orders completed']];
    $stats = [];
    foreach ($statDefaults as $i => [$dv, $dl]) {
        $n = $i + 1;
        $stats[] = ['value' => max(0, (int) preg_replace('/\D/', '', (string) $cfg("stat_{$n}_value", $dv))), 'label' => $cfg("stat_{$n}_label", $dl)];
    }
    $revHeading = $cfg('reviews_heading', 'What our customers say');

    $svEyebrow = $cfg('services_eyebrow', 'What we clean');
    $svHigh    = $cfg('services_heading_highlight', 'Laundry & dry cleaning');
    $svRest    = $cfg('services_heading_rest', 'services in Kitengela');
    $svDesc    = $cfg('services_description', 'Everything you wear or sleep on, cleaned with care and returned to your door.');

    $howEyebrow = $cfg('how_eyebrow', 'How it works');
    $howH1      = $cfg('how_heading_1', 'How FreshMark');
    $howH2      = $cfg('how_heading_2', 'works');
    $howDesc    = $cfg('how_description', 'Four simple steps. You choose the time, we do the heavy lifting.');

    $stepDefaults = [
        ['Request',            'Choose your garments, a pickup time and your address from your dashboard.'],
        ['We collect',         'Our rider comes to your door in Kitengela at the time you chose.'],
        ['We clean and press', 'Dry cleaning, washing and ironing by our team, tracked at every stage.'],
        ['Back at your door',  'We message you the moment it is ready. Collect with your barcode or have it delivered.'],
    ];
    $steps = [];
    foreach ($stepDefaults as $i => [$dt, $dd]) {
        $n = $i + 1;
        $steps[] = ['t' => $cfg("step_{$n}_title", $dt), 'd' => $cfg("step_{$n}_text", $dd)];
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
       navy   #14163F  text and the dark closing section
       aqua   #0B8DB5 / #0EA5C6 accents, soft tints for backgrounds
       orange #F97316  only on the main action buttons
       corners: 3px on cards and buttons                              */
    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $h2Class    = 'font-extrabold tracking-[-0.025em] leading-[1.08] text-[#14163F]';
    $h2Style    = 'font-size: clamp(1.75rem, 5.4vw, 3rem);';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $bubbles = [
        [6, 18, 14, 0, 0], [14, 46, 19, 3, 0], [24, 12, 11, 6, 1], [33, 30, 16, 1, 0],
        [44, 60, 22, 8, 1], [53, 16, 12, 4, 1], [63, 38, 18, 2, 0], [72, 22, 13, 7, 1],
        [81, 54, 21, 5, 0], [88, 14, 10, 9, 1], [93, 34, 17, 0, 1], [3, 40, 20, 10, 1],
    ];
    $bubblesSmall = [[10, 26, 15, 0, 0], [28, 14, 12, 4, 1], [50, 44, 20, 2, 0], [68, 18, 13, 6, 1], [84, 34, 17, 1, 0], [95, 12, 11, 8, 1]];
    $tileBubbles  = [[12, 20, 9, 0], [38, 12, 7, 2], [62, 26, 11, 1], [84, 14, 8, 3]];

    $wave = fn (string $fill, string $class = '') =>
        '<div class="fm-wave-wrap ' . $class . '" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $tints = ['#DDF2F9', '#E3F6EF', '#EAF0FB', '#E6F7FC'];
    $drop  = '<path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/>';
    $star  = '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>';
@endphp

<x-slot name="head">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="theme-color" content="#E3F6FB">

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
    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(28px, 5vw, 60px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }

    /* ---- Services background: drifting light ---- */
    .fm-blob {
        position: absolute; border-radius: 9999px; filter: blur(46px); opacity: .55; pointer-events: none;
        animation: fmBlob 24s ease-in-out infinite alternate; will-change: transform;
    }
    @keyframes fmBlob { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(var(--bx, 60px), var(--by, -40px), 0) scale(1.18); } }

    /* ---- Hero mosaic (short, fades into the page) ---- */
    .fm-fade {
        -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 24%, #000 52%, transparent 100%);
                mask-image: linear-gradient(to bottom, transparent 0, #000 24%, #000 52%, transparent 100%);
    }
    .fm-col { animation: fmUp var(--dur, 50s) linear infinite; will-change: transform; }
    .fm-col.fm-rev { animation-name: fmDown; }
    .fm-mosaic:hover .fm-col { animation-play-state: paused; }
    @keyframes fmUp   { from { transform: translateY(0); }    to { transform: translateY(-50%); } }
    @keyframes fmDown { from { transform: translateY(-50%); } to { transform: translateY(0); } }

    /* ---- Review cards: cyan to orange, as in the design ---- */
    .fm-rcard {
        background: linear-gradient(90deg, #04B8EF 0%, #3FA3B8 22%, #8A8670 52%, #D2692F 80%, #FF5A06 100%);
        transform-origin: 0 100%;
        box-shadow: 0 18px 34px -22px rgba(20, 22, 63, .55);
        transition: transform .65s cubic-bezier(.4, .1, .2, 1), opacity .5s ease;
        will-change: transform;
    }

    /* ---- Service cards: water rises on hover ---- */
    .fm-fill {
        position: absolute; inset: 0; z-index: 0; pointer-events: none;
        background: linear-gradient(to top, #CDEEF7, #EAF8FC);
        transform: translateY(101%); transition: transform .6s cubic-bezier(.3, .7, .2, 1);
    }
    .fm-card:hover .fm-fill, .fm-card:focus-visible .fm-fill { transform: translateY(0); }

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
        .fm-bubble, .fm-wave, .fm-blob, .fm-col, .fm-stage-dot, .fm-stage-label, .fm-line-fill { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-copy-2 { display: none; }
        .fm-rcard, .fm-fill { transition: none; }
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
                <div class="relative w-full max-w-[480px] aspect-square bg-white shadow-2xl rounded-[3px] overflow-hidden">
                    <button type="button" @click="close()" aria-label="Close promotion"
                        class="absolute top-3 right-3 z-10 w-10 h-10 rounded-[3px] bg-[#14163F] text-white text-xl leading-none hover:bg-[#0B8DB5] transition-colors">&times;</button>
                    <a href="{{ $promoLink }}" @click="close()" class="block w-full h-full">
                        <img src="{{ $promoImage }}" alt="Special promotion" class="w-full h-full object-cover">
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= 1. HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-white">

        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}"
                    style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -700px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 pt-14 sm:pt-20 text-center">
            <h1 class="font-extrabold tracking-[-0.03em] leading-[1.04] text-[#14163F]" style="font-size: clamp(2.4rem, 9vw, 4.6rem);">
                @if ($heading1 !== '')<span class="block">{{ $heading1 }}</span>@endif
                @if ($heading2 !== '')<span class="block text-[#0B8DB5]">{{ $heading2 }}</span>@endif
            </h1>

            <p class="mt-5 mx-auto max-w-2xl text-base sm:text-lg leading-relaxed text-[#14163F]/70">{{ $heroText }}</p>

            <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">
                    {{ $ctaPrimary }}
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <a href="#services" class="{{ $btnGhost }}">{{ $ctaSecondary }}</a>
            </div>
        </div>

        {{-- Short mosaic that fades in and out so the hero melts into the next section --}}
        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 mt-8 sm:mt-10">
            <div class="fm-mosaic fm-fade relative h-[230px] sm:h-[290px] lg:h-[340px] overflow-hidden">
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 sm:gap-3 h-full">
                    @foreach ($mosaicCols as $ci => $col)
                        <div class="h-full overflow-hidden {{ $ci === 3 ? 'hidden sm:block' : '' }}">
                            <div class="fm-col {{ $ci % 2 === 1 ? 'fm-rev' : '' }}" style="--dur: {{ $mosaicSpeeds[$ci] }}s;">
                                @foreach ([1, 2] as $copy)
                                    <div class="{{ $copy === 2 ? 'fm-copy-2' : '' }}" @if ($copy === 2) aria-hidden="true" @endif>
                                        @foreach ($col as $ti => $tile)
                                            @php $aspect = $mosaicAspects[($ci * 2 + $ti) % 4]; @endphp
                                            @if ($tile['type'] === 'img')
                                                <div class="mb-2 sm:mb-3 overflow-hidden rounded-[3px] bg-[#CDEEF7] {{ $aspect }}">
                                                    <img src="{{ $tile['src'] }}" alt="{{ $copy === 1 ? $tile['alt'] : '' }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                                </div>
                                            @else
                                                <div class="mb-2 sm:mb-3 rounded-[3px] p-3 sm:p-5 flex items-end {{ $aspect }} {{ $tile['cls'] }}">
                                                    <span class="text-lg sm:text-2xl font-extrabold tracking-tight leading-none">{{ $tile['text'] }}<span class="text-[#0EA5C6]">.</span></span>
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
    </section>

        {{-- ================= 2. TRUST: counts left, cascading review cards right ================= --}}
    <section class="bg-white">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 pt-2 pb-14 sm:pb-20 grid lg:grid-cols-12 gap-10 lg:gap-14 items-center">

            {{-- Counts --}}
            <div class="lg:col-span-5" data-reveal>
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-[#14163F] max-w-sm">{{ $trustHeading }}</h2>

                <dl class="mt-6 grid grid-cols-3 gap-3 sm:gap-6">
                    @foreach ($stats as $stat)
                        <div class="flex flex-col-reverse border-t-2 border-[#0EA5C6]/40 pt-3">
                            <dt class="mt-1.5 text-[10px] sm:text-[11px] font-semibold uppercase tracking-[0.1em] leading-snug text-[#14163F]/50">{{ $stat['label'] }}</dt>
                            <dd class="whitespace-nowrap font-extrabold tracking-[-0.03em] leading-none tabular-nums text-[#14163F]"
                                style="font-size: clamp(1.75rem, 5.4vw, 2.5rem);"
                                x-data="animatedNumber({{ $stat['value'] }})">
                                <span x-text="value">{{ $stat['value'] }}</span><span class="text-[#0EA5C6]">+</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Review cards (cards only, no heading) --}}
            <div class="lg:col-span-7" data-reveal style="--rd: 120ms;">
                @if ($reviewCards->count() > 0)
                    <div x-data="reviewFan({{ $reviewCards->count() }})"
                        @mouseenter="paused = true" @mouseleave="paused = false"
                        @focusin="paused = true" @focusout="paused = false"
                        class="w-full max-w-md lg:max-w-[30rem] lg:ml-auto">

                        {{-- Stage height = front card + room for the two fanned cards behind it --}}
                        <div class="relative h-[212px] sm:h-[256px] cursor-pointer select-none" @click="next()" role="group" aria-label="Customer reviews">
                            @foreach ($reviewCards as $i => $r)
                                <figure class="fm-rcard absolute inset-x-0 bottom-0 h-[84px] sm:h-[108px] flex items-center gap-3 sm:gap-4 px-3.5 sm:px-5 rounded-[18px] sm:rounded-[22px] text-white overflow-hidden"
                                    style="z-index: {{ $reviewCards->count() - $i }};"
                                    :style="cardStyle({{ $i }})"
                                    :aria-hidden="base({{ $i }}) !== 0 ? 'true' : 'false'">

                                    {{-- Photo with orange ring --}}
                                    <span class="shrink-0 w-[52px] h-[52px] sm:w-[68px] sm:h-[68px] rounded-full p-[2px] bg-[#FF5A06]">
                                        @if ($r['photo'])
                                            <img src="{{ $r['photo'] }}" alt="{{ $r['name'] }}" loading="lazy" decoding="async" class="w-full h-full rounded-full object-cover bg-[#5f5a63]">
                                        @else
                                            <span class="w-full h-full rounded-full bg-white/90 text-[#14163F] text-lg sm:text-2xl font-bold flex items-center justify-center">{{ $r['initial'] }}</span>
                                        @endif
                                    </span>

                                    {{-- Stars, divider and the review --}}
                                    <div class="flex-1 min-w-0 text-right">
                                        <div class="flex justify-end gap-0.5" aria-label="{{ $r['rating'] }} out of 5">
                                            @for ($s = 1; $s <= 5; $s++)
                                                <svg class="w-[12px] h-[12px] sm:w-[16px] sm:h-[16px]" viewBox="0 0 24 24" stroke-linejoin="round"
                                                    @if ($s <= $r['rating']) fill="#fff" stroke="#fff" @else fill="none" stroke="#fff" stroke-width="1.6" @endif>{!! $star !!}</svg>
                                            @endfor
                                        </div>
                                        <div class="mt-1 h-px w-full bg-white/80"></div>
                                        <blockquote class="mt-1 text-[11.5px] sm:text-[14px] leading-snug font-medium line-clamp-2">{{ $r['text'] }}</blockquote>
                                        <figcaption class="mt-0.5 text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-white/75">{{ $r['name'] }}</figcaption>
                                    </div>
                                </figure>
                            @endforeach
                        </div>

                        @if ($reviewCards->count() > 1)
                            <div class="flex items-center justify-between mt-2">
                                <div class="flex items-center gap-1.5" aria-hidden="true">
                                    @foreach ($reviewCards as $i => $r)
                                        <span class="h-1 rounded-full transition-all duration-300" :class="cur === {{ $i }} ? 'w-6 bg-[#FF5A06]' : 'w-1.5 bg-[#14163F]/20'"></span>
                                    @endforeach
                                </div>
                                <button type="button" @click.stop="next()" class="text-xs font-semibold text-[#14163F] hover:text-[#0B8DB5] transition-colors">Next review &rarr;</button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="w-full max-w-md lg:max-w-[30rem] lg:ml-auto">
                        <div class="fm-rcard flex flex-col justify-center min-h-[96px] rounded-[18px] sm:rounded-[22px] px-5 sm:px-6 py-4 text-white">
                            <p class="text-sm sm:text-base font-semibold">Be the first to review us</p>
                            <p class="mt-0.5 text-xs sm:text-sm text-white/85">Place an order, then share your experience from your dashboard.</p>
                            <a href="{{ $orderHref }}" class="mt-1.5 text-xs sm:text-sm font-semibold underline underline-offset-4">Request an order &rarr;</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
    
    {{-- ================= 3. SERVICES (animated water background + slider) ================= --}}
    <section id="services" class="relative overflow-hidden bg-gradient-to-b from-[#DDF3FA] via-[#CFEEF7] to-[#E4F6FB] pt-24 sm:pt-32 pb-24 sm:pb-32 scroll-mt-16" x-data="slider()">

        {{-- Animated background: drifting light, rising bubbles, flowing waves --}}
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            <span class="fm-blob" style="left:-8%; top:8%; width:340px; height:340px; background:#7DD3F0; --bx:90px; --by:-50px; animation-duration:24s;"></span>
            <span class="fm-blob" style="right:-10%; top:34%; width:380px; height:380px; background:#A5E4F3; --bx:-80px; --by:60px; animation-duration:30s;"></span>
            <span class="fm-blob" style="left:28%; bottom:-10%; width:320px; height:320px; background:#B8EBDD; --bx:70px; --by:-70px; animation-duration:27s;"></span>
            @foreach ($bubblesSmall as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -760px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>
        <div class="absolute top-0 inset-x-0 rotate-180">{!! $wave('#ffffff') !!}</div>
        <div class="absolute bottom-0 inset-x-0">{!! $wave('#ffffff') !!}</div>

        <div class="relative z-10">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
                    <div class="max-w-2xl">
                        <p class="{{ $eyebrow }}">{{ $svEyebrow }}</p>
                        <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                            <span class="text-[#0B8DB5]">{{ $svHigh }}</span> {{ $svRest }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-[#14163F]/70">{{ $svDesc }}</p>
                    </div>

                    <div class="hidden sm:flex items-center gap-2">
                        <button type="button" @click="go(-1)" :disabled="!canPrev" aria-label="Previous services"
                            class="w-11 h-11 rounded-[3px] border border-[#14163F]/20 bg-white flex items-center justify-center text-[#14163F] hover:border-[#0EA5C6] disabled:opacity-35 disabled:cursor-not-allowed transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <button type="button" @click="go(1)" :disabled="!canNext" aria-label="Next services"
                            class="w-11 h-11 rounded-[3px] border border-[#14163F]/20 bg-white flex items-center justify-center text-[#14163F] hover:border-[#0EA5C6] disabled:opacity-35 disabled:cursor-not-allowed transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Track bleeds to the screen edge on phones so the next card peeks in --}}
            <div class="mt-8 sm:mt-10 max-w-6xl mx-auto sm:px-8">
                <ul x-ref="track" @scroll.passive="update()"
                    class="fm-noscroll flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth px-5 sm:px-0 scroll-px-5 pb-3">
                    @foreach ($serviceRows as $i => $svc)
                        <li data-card class="snap-start shrink-0 w-[82%] sm:w-[calc(50%-8px)] lg:w-[calc(33.333%-11px)]">
                            <a href="{{ $svc['id'] ? '/service?id=' . $svc['id'] : '/services' }}"
                                class="fm-card group relative h-full flex flex-col overflow-hidden rounded-[3px] bg-white border border-white shadow-[0_18px_38px_-26px_rgba(11,141,181,0.7)] hover:-translate-y-1 transition-transform duration-300 outline-none focus-visible:ring-2 focus-visible:ring-[#0EA5C6]">

                                <span class="fm-fill"></span>

                                <div class="relative z-10 aspect-[16/11] overflow-hidden">
                                    @if ($svc['image'])
                                        <img src="{{ $svc['image'] }}" alt="{{ $svc['name'] }} in Kitengela" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                    @else
                                        <div class="relative w-full h-full overflow-hidden" style="background: {{ $tints[$i % 4] }};">
                                            <span class="absolute -right-10 -top-10 w-44 h-44 rounded-full border-[16px] border-white/70"></span>
                                            @foreach ($tileBubbles as [$tx, $ts, $td, $tl])
                                                <span class="fm-bubble" style="left: {{ $tx }}%; width: {{ $ts }}px; height: {{ $ts }}px; --dur: {{ $td }}s; --rise: -230px; bottom: -30px; animation-delay: -{{ $tl }}s;"></span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <span class="absolute left-3 top-3 rounded-[2px] bg-white/90 px-2 py-0.5 text-[11px] font-bold tabular-nums text-[#14163F]">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                </div>

                                <div class="relative z-10 flex-1 flex flex-col p-5">
                                    <h3 class="text-lg sm:text-xl font-extrabold tracking-tight text-[#14163F]">{{ $svc['name'] }}</h3>
                                    @if ($svc['description'])
                                        <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65 line-clamp-3">{{ \Illuminate\Support\Str::limit($svc['description'], 130) }}</p>
                                    @endif

                                    <div class="mt-auto pt-5 flex items-center justify-between gap-3">
                                        <div class="flex flex-wrap gap-2">
                                            @if ($svc['from'])
                                                <span class="rounded-[2px] bg-[#E6F7FC] group-hover:bg-white px-2.5 py-1 text-xs font-semibold text-[#0B7A9E] transition-colors">From KES {{ number_format($svc['from']) }}</span>
                                            @endif
                                            @if ($svc['turnaround'])
                                                <span class="rounded-[2px] bg-[#F1F3F9] group-hover:bg-white px-2.5 py-1 text-xs font-semibold text-[#14163F]/65 transition-colors">{{ $svc['turnaround'] }}</span>
                                            @endif
                                        </div>
                                        <span class="shrink-0 w-9 h-9 rounded-[3px] bg-[#14163F] text-white flex items-center justify-center group-hover:bg-[#0B8DB5] transition-colors" aria-hidden="true">
                                            <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 px-5 sm:px-0 flex items-center gap-5">
                    <div class="relative flex-1 h-1 rounded-full bg-[#14163F]/10 overflow-hidden" aria-hidden="true">
                        <span class="absolute inset-y-0 w-1/3 rounded-full bg-[#0B8DB5] transition-[left] duration-150" :style="'left:' + (progress * 66.66) + '%'"></span>
                    </div>
                    <a href="/services" class="shrink-0 text-sm font-semibold text-[#14163F] border-b-2 border-[#0B8DB5] pb-0.5 hover:text-[#0B8DB5] transition-colors">All services &amp; prices</a>
                </div>
            </div>

            <div class="max-w-6xl mx-auto px-5 sm:px-8 mt-10 flex" data-reveal>
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }} w-full sm:w-auto">{{ $ctaPrimary }}</a>
            </div>
        </div>
    </section>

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

            <ol class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                @foreach ($steps as $i => $step)
                    <li class="relative border-t border-[#14163F]/15 pt-6" data-reveal style="--rd: {{ $i * 90 }}ms;">
                        <span class="absolute -top-px left-0 h-[2px] w-12 bg-[#0EA5C6]" aria-hidden="true"></span>
                        <p class="text-4xl font-extrabold tabular-nums text-[#0B8DB5]">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</p>
                        <h3 class="mt-4 text-lg font-extrabold tracking-tight text-[#14163F]">{{ $step['t'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65">{{ $step['d'] }}</p>
                    </li>
                @endforeach
            </ol>

            {{-- Tracked-stages strip --}}
            <div class="mt-14 border-t border-[#14163F]/10 pt-8" data-reveal>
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
                    <span class="absolute -left-3 -bottom-3 w-full h-full rounded-[3px] bg-[#CDEEF7]" aria-hidden="true"></span>
                    <div class="relative aspect-[5/4] sm:aspect-[4/3] lg:aspect-[4/5] rounded-[3px] overflow-hidden bg-white">
                        <img src="{{ $whyImage }}" alt="Laundry and dry cleaning care in Kitengela - FreshMark" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    </div>
                </div>
            @else
                <div class="relative order-first rounded-[3px] bg-[#14163F] text-white p-8 sm:p-10 min-h-[260px] lg:min-h-[420px] flex flex-col justify-between overflow-hidden" data-reveal>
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
                            <span class="shrink-0 w-11 h-11 rounded-[3px] bg-white border border-[#DDEFF6] text-[#0B8DB5] flex items-center justify-center">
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

    {{-- ================= 6. FAQ ================= --}}
    <section id="faq" class="bg-white py-16 sm:py-24 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-8 lg:gap-16">
            <div class="lg:col-span-4" data-reveal>
                <p class="{{ $eyebrow }}">{{ $faqEyebrow }}</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">{{ $faqHeading }}</h2>
                <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">{{ $faqDesc }}</p>
            </div>

            <div class="lg:col-span-8 space-y-3" x-data="{ open: 0 }">
                @foreach ($faqs as $i => $faq)
                    <div class="rounded-[3px] border transition-colors" :class="open === {{ $i }} ? 'bg-[#F4FBFD] border-[#BFE6F2]' : 'bg-white border-[#14163F]/12'" data-reveal style="--rd: {{ $i * 50 }}ms;">
                        <h3>
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="open === {{ $i }}" aria-controls="faq-{{ $i }}"
                                class="w-full flex items-center justify-between gap-4 px-5 py-4 min-h-[56px] text-left">
                                <span class="text-[15px] sm:text-base font-bold tracking-tight text-[#14163F]">{{ $faq['q'] }}</span>
                                <span class="shrink-0 w-7 h-7 rounded-[3px] bg-white border border-[#14163F]/10 flex items-center justify-center text-[#0B8DB5] transition-transform duration-300" :class="open === {{ $i }} ? 'rotate-45' : ''" aria-hidden="true">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                                </span>
                            </button>
                        </h3>
                        <div id="faq-{{ $i }}" x-show="open === {{ $i }}" x-transition.opacity.duration.200ms @if ($i > 0) style="display: none;" @endif>
                            <p class="px-5 pb-5 pr-12 text-[15px] leading-relaxed text-[#14163F]/70">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= 7. FINAL CALL ================= --}}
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
                <a href="/services" class="inline-flex items-center justify-center h-12 px-7 rounded-[3px] border border-white/35 hover:bg-white hover:text-[#14163F] text-white text-sm font-semibold transition">{{ $ctaSecondary }}</a>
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

        // Review cards: the front card leaves every 3 seconds and the fanned cards move forward
        Alpine.data('reviewFan', (count) => ({
            n: count,
            cur: 0,
            flipping: false,
            paused: false,
            init() {
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (this.n < 2 || reduced) return;
                setInterval(() => { if (!this.paused && !document.hidden) this.next(); }, 3000);
            },
            base(i) { return (i - this.cur + this.n) % this.n; },
            next() {
                if (this.flipping || this.n < 2) return;
                this.flipping = true;
                setTimeout(() => { this.cur = (this.cur + 1) % this.n; this.flipping = false; }, 650);
            },
            cardStyle(i) {
                const b = this.base(i);
                const exit = b === 0 && this.flipping;
                const eff = this.flipping && b > 0 ? b - 1 : b;
                const p = Math.min(eff, 2);
                const fan = ['none', 'translate(4%, -100%) rotate(12deg)', 'translate(9%, -142%) rotate(23deg)'];
                const t = exit ? 'translate(28px, -22px) rotate(3deg)' : fan[p];
                const hidden = exit || eff >= 3;
                // The card that just left snaps to the back without animating
                const snap = !this.flipping && b === this.n - 1 && this.n > 1;
                return 'transform:' + t + ';opacity:' + (hidden ? 0 : 1) + ';z-index:' + (this.n - b) + ';' + (snap ? 'transition:none;' : '');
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