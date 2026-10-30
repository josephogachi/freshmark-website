<x-layouts.app :title="'Contact Us | ' . (\App\Models\Setting::where('key', 'business_name')->value('value') ?: 'FreshMark Dry Cleaners')">

@php
    /* ---- Settings: same loader the homepage uses (key/value rows, with a single-row fallback) ---- */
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

    $businessName = (string) $cfg('business_name', 'FreshMark Dry Cleaners');
    $phone        = (string) $cfg('contact_phone', '0729 998 509');
    $phoneDigits  = preg_replace('/\D/', '', $phone);
    $phoneTel     = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;
    $waNumber     = str_starts_with($phoneDigits, '0') ? '254' . substr($phoneDigits, 1) : $phoneDigits;
    $email        = (string) $cfg('contact_email', $cfg('support_email', 'info@freshmarkdrycleaners.co.ke'));
    $address      = (string) $cfg('contact_address', 'Kitengela Town, Kajiado, Kenya');
    $hours        = $cfg('business_hours');

    $facebook  = $cfg('social_facebook', $cfg('facebook_url'));
    $instagram = $cfg('social_instagram', $cfg('instagram_url'));

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }
    $orderHref = $isCustomer ? url('/dashboard') : url('/login');

    /* SEO */
    $metaTitle = 'Contact Us | ' . $businessName;
    $metaDescription = 'Contact ' . $businessName . ' in Kitengela. Call, WhatsApp, email or send us a message about laundry, dry cleaning, pricing or an existing order.';

    $contactSchema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'ContactPage',
        'name'       => $metaTitle,
        'url'        => url()->current(),
        'mainEntity' => [
            '@type'     => 'DryCleaningOrLaundry',
            'name'      => $businessName,
            'telephone' => $phoneTel,
            'email'     => $email,
            'address'   => ['@type' => 'PostalAddress', 'addressLocality' => 'Kitengela', 'addressCountry' => 'KE'],
        ],
    ];
    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG;

    /* ---- Look and feel: identical tokens to the homepage ---- */
    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $h2Class    = 'font-extrabold tracking-[-0.025em] leading-[1.08] text-[#14163F]';
    $h2Style    = 'font-size: clamp(1.75rem, 5.4vw, 3rem);';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';
    $field      = 'w-full h-12 px-4 rounded-[3px] bg-white border border-[#14163F]/15 text-sm font-medium text-[#14163F] placeholder:text-[#14163F]/35 outline-none transition focus:border-[#0EA5C6] focus:ring-2 focus:ring-[#0EA5C6]/25';
    $label      = 'block mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14163F]/60';

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $bubbles = [
        [6, 18, 14, 0, 0], [14, 46, 19, 3, 0], [24, 12, 11, 6, 1], [33, 30, 16, 1, 0],
        [44, 60, 22, 8, 1], [53, 16, 12, 4, 1], [63, 38, 18, 2, 0], [72, 22, 13, 7, 1],
        [81, 54, 21, 5, 0], [88, 14, 10, 9, 1], [93, 34, 17, 0, 1],
    ];
    $bubblesSmall = [[10, 26, 15, 0, 0], [28, 14, 12, 4, 1], [50, 44, 20, 2, 0], [68, 18, 13, 6, 1], [84, 34, 17, 1, 0], [95, 12, 11, 8, 1]];

    $wave = fn (string $fill, string $class = '') =>
        '<div class="fm-wave-wrap ' . $class . '" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $drop = '<path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/>';

    $channels = [
        [
            'label' => 'Call us',
            'value' => $phone,
            'href'  => 'tel:' . $phoneTel,
            'icon'  => '<path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>',
            'external' => false,
        ],
        [
            'label' => 'WhatsApp',
            'value' => 'Chat with us on ' . $phone,
            'href'  => 'https://wa.me/' . $waNumber,
            'icon'  => '<path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>',
            'external' => true,
        ],
        [
            'label' => 'Email',
            'value' => $email,
            'href'  => 'mailto:' . $email,
            'icon'  => '<path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
            'external' => false,
        ],
        [
            'label' => 'Visit our store',
            'value' => $address,
            'href'  => '#map',
            'icon'  => '<path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'external' => false,
        ],
    ];
@endphp

<x-slot name="head">
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#E3F6FB">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $businessName }}">
    <meta property="og:locale" content="en_KE">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">

    <script type="application/ld+json">{!! json_encode($contactSchema, $jsonFlags) !!}</script>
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

    /* ---- Scroll reveal (only hides content when JS is running) ---- */
    .fm-js [data-reveal] { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; transition-delay: var(--rd, 0ms); }
    .fm-js [data-reveal].is-in { opacity: 1; transform: none; }

    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-js [data-reveal] { opacity: 1; transform: none; transition: none; }
    }
</style>

<script>document.documentElement.classList.add('fm-js');</script>

<div class="w-full overflow-x-clip text-[#14163F] antialiased" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ================= 1. HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-[#F4FBFD]">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}"
                    style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -520px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 pt-14 sm:pt-20 pb-20 sm:pb-28 text-center">
            <p class="{{ $eyebrow }}">Contact us</p>
            <h1 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.04] text-[#14163F]" style="font-size: clamp(2.2rem, 8vw, 4rem);">
                We would love to <span class="text-[#0B8DB5]">hear from you.</span>
            </h1>
            <p class="mt-5 mx-auto max-w-2xl text-base sm:text-lg leading-relaxed text-[#14163F]/70">
                Questions about our laundry and dry cleaning services, pricing, or an order in progress? Reach out and our team in Kitengela will help.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="tel:{{ $phoneTel }}" class="{{ $btnPrimary }}">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $channels[0]['icon'] !!}</svg>
                    Call {{ $phone }}
                </a>
                <a href="#message" class="{{ $btnGhost }}">Send a message</a>
            </div>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#F4FBFD') !!}</div>
    </section>

    {{-- ================= 2. CHANNELS + FORM ================= --}}
    <section class="bg-[#F4FBFD] pt-6 sm:pt-10 pb-16 sm:pb-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid lg:grid-cols-12 gap-10 lg:gap-14 items-start">

            {{-- Left: ways to reach us --}}
            <div class="lg:col-span-5" data-reveal>
                <p class="{{ $eyebrow }}">Direct channels</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                    Pick the way that <span class="text-[#0B8DB5]">suits you</span>
                </h2>
                <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">
                    Call, chat on WhatsApp, write to us, or drop by our store in Kitengela.
                </p>

                <ul class="mt-8 space-y-3">
                    @foreach ($channels as $ch)
                        <li>
                            <a href="{{ $ch['href'] }}" @if ($ch['external']) target="_blank" rel="noopener noreferrer" @endif
                                class="group flex items-center gap-4 p-4 rounded-[3px] bg-white border border-[#14163F]/10 hover:border-[#0EA5C6] hover:-translate-y-0.5 transition duration-300 outline-none focus-visible:ring-2 focus-visible:ring-[#0EA5C6]">
                                <span class="shrink-0 w-11 h-11 rounded-[3px] bg-[#E6F7FC] text-[#0B8DB5] flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ch['icon'] !!}</svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14163F]/50">{{ $ch['label'] }}</span>
                                    <span class="block mt-0.5 text-[15px] font-bold tracking-tight text-[#14163F] break-words">{{ $ch['value'] }}</span>
                                </span>
                                <svg class="shrink-0 w-4 h-4 text-[#14163F]/30 group-hover:text-[#0B8DB5] group-hover:translate-x-0.5 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($hours)
                    <div class="mt-6 p-4 rounded-[3px] bg-white border border-[#14163F]/10">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14163F]/50">Opening hours</p>
                        <p class="mt-1 text-[15px] font-semibold text-[#14163F] whitespace-pre-line">{{ $hours }}</p>
                    </div>
                @endif

                @if ($facebook || $instagram)
                    <div class="mt-8">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14163F]/50 mb-3">Follow us</p>
                        <div class="flex items-center gap-2">
                            @if ($facebook)
                                <a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                                    class="w-10 h-10 rounded-[3px] bg-white border border-[#14163F]/12 text-[#14163F] hover:bg-[#14163F] hover:text-white flex items-center justify-center transition-colors">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd"/></svg>
                                </a>
                            @endif
                            @if ($instagram)
                                <a href="{{ $instagram }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"
                                    class="w-10 h-10 rounded-[3px] bg-white border border-[#14163F]/12 text-[#14163F] hover:bg-[#14163F] hover:text-white flex items-center justify-center transition-colors">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right: message form --}}
            <div id="message" class="lg:col-span-7 scroll-mt-24" data-reveal style="--rd: 120ms;">
                <div class="relative">
                    <span class="absolute -left-2 -bottom-2 w-full h-full rounded-[3px] bg-[#CDEEF7] hidden sm:block" aria-hidden="true"></span>

                    <div class="relative p-6 sm:p-9 rounded-[3px] bg-white border border-[#14163F]/10"
                        x-data="contactForm('{{ csrf_token() }}')">

                        <h3 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#14163F]">Send us a message</h3>
                        <p class="mt-1.5 text-[15px] text-[#14163F]/65">Fill in the form and we will get back to you.</p>

                        {{-- Success --}}
                        <div x-show="status === 'success'" x-cloak x-transition.opacity role="status" aria-live="polite"
                            class="mt-6 flex items-start gap-3 p-4 rounded-[3px] bg-[#E3F6EF] border border-[#B8EBDD] text-[#0F5F4A]">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                            <p class="text-sm font-semibold">Thank you! Your message has been sent and our team will get back to you shortly.</p>
                        </div>

                        {{-- Error --}}
                        <div x-show="status === 'error'" x-cloak x-transition.opacity role="alert"
                            class="mt-6 flex items-start gap-3 p-4 rounded-[3px] bg-red-50 border border-red-200 text-red-800">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                            <p class="text-sm font-semibold" x-text="message"></p>
                        </div>

                        <form @submit.prevent="submit" class="mt-6 space-y-4" novalidate>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="c-name" class="{{ $label }}">Your name</label>
                                    <input id="c-name" type="text" name="name" x-model="form.name" required autocomplete="name" placeholder="John Doe" class="{{ $field }}"
                                        :class="errors.name ? '!border-red-400' : ''">
                                    <p x-show="errors.name" x-cloak x-text="errors.name" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                                <div>
                                    <label for="c-email" class="{{ $label }}">Your email</label>
                                    <input id="c-email" type="email" name="email" x-model="form.email" required autocomplete="email" placeholder="john@example.com" class="{{ $field }}"
                                        :class="errors.email ? '!border-red-400' : ''">
                                    <p x-show="errors.email" x-cloak x-text="errors.email" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="c-phone" class="{{ $label }}">Phone number</label>
                                    <input id="c-phone" type="tel" name="phone" x-model="form.phone" required autocomplete="tel" placeholder="0712 345 678" class="{{ $field }}"
                                        :class="errors.phone ? '!border-red-400' : ''">
                                    <p x-show="errors.phone" x-cloak x-text="errors.phone" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                                <div>
                                    <label for="c-subject" class="{{ $label }}">Subject</label>
                                    <input id="c-subject" type="text" name="subject" x-model="form.subject" required placeholder="Inquiry about..." class="{{ $field }}"
                                        :class="errors.subject ? '!border-red-400' : ''">
                                    <p x-show="errors.subject" x-cloak x-text="errors.subject" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                            </div>

                            <div>
                                <label for="c-message" class="{{ $label }}">Message</label>
                                <textarea id="c-message" name="message" x-model="form.message" required rows="5" placeholder="Write your message here..."
                                    class="w-full px-4 py-3 rounded-[3px] bg-white border border-[#14163F]/15 text-sm font-medium text-[#14163F] placeholder:text-[#14163F]/35 outline-none transition focus:border-[#0EA5C6] focus:ring-2 focus:ring-[#0EA5C6]/25 resize-none"
                                    :class="errors.message ? '!border-red-400' : ''"></textarea>
                                <p x-show="errors.message" x-cloak x-text="errors.message" class="mt-1 text-xs font-medium text-red-600"></p>
                            </div>

                            <button type="submit" :disabled="sending" class="{{ $btnPrimary }} w-full disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg x-show="sending" x-cloak class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="sending ? 'Sending message...' : 'Send message'">Send message</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= 3. MAP ================= --}}
    <section id="map" class="bg-white py-16 sm:py-24 scroll-mt-16">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-8" data-reveal>
                <div class="max-w-2xl">
                    <p class="{{ $eyebrow }}">Find us</p>
                    <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">
                        Our store in <span class="text-[#0B8DB5]">Kitengela</span>
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">{{ $address }}. Outside our pickup zone? Drop your garments here and we handle the rest.</p>
                </div>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($businessName . ' Kitengela') }}" target="_blank" rel="noopener noreferrer" class="{{ $btnGhost }}">Open in Google Maps</a>
            </div>

            <div class="relative" data-reveal style="--rd: 100ms;">
                <span class="absolute -left-2 -bottom-2 w-full h-full rounded-[3px] bg-[#CDEEF7] hidden sm:block" aria-hidden="true"></span>
                <div class="relative h-[320px] sm:h-[440px] rounded-[3px] overflow-hidden border border-[#14163F]/10 bg-[#E6F7FC]">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d127622.75971485906!2d36.87979641777218!3d-1.5036980590824795!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f768007a0dc23%3A0xc39bc6b3c9fc13c3!2sKitengela!5e0!3m2!1sen!2ske!4v1716900000000!5m2!1sen!2ske"
                        width="100%" height="100%" style="border: 0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="Map of our store in Kitengela"></iframe>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= 4. FINAL CALL ================= --}}
    <section class="relative overflow-hidden bg-[#14163F] text-white">
        <div class="absolute top-0 inset-x-0 rotate-180">{!! $wave('#ffffff') !!}</div>

        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubblesSmall as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -480px; animation-delay: -{{ $bl }}s; opacity: .55;"></span>
            @endforeach
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8 pt-24 sm:pt-32 pb-16 sm:pb-24" data-reveal>
            <p class="inline-flex items-center gap-2 text-sm font-semibold text-[#9FDDF0]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $drop !!}</svg> Pickup &amp; delivery in Kitengela
            </p>

            <h2 class="mt-5 font-extrabold tracking-[-0.03em] leading-[1.05] max-w-3xl" style="font-size: clamp(2rem, 7vw, 4rem);">
                Fresh laundry is one <span class="text-[#7DD3F0]">request</span> away.
            </h2>

            <div class="mt-9 flex flex-col sm:flex-row gap-3">
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">Request an order</a>
                <a href="/services" class="inline-flex items-center justify-center h-12 px-7 rounded-[3px] border border-white/35 hover:bg-white hover:text-[#14163F] text-white text-sm font-semibold transition">View services</a>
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
        // Contact form: posts JSON to /contact-messages and shows inline success / error messages
        Alpine.data('contactForm', (token) => ({
            form: { name: '', email: '', phone: '', subject: '', message: '' },
            errors: {},
            sending: false,
            status: null,   // 'success' | 'error' | null
            message: '',

            async submit() {
                if (this.sending) return;

                this.errors = {};
                this.status = null;
                this.message = '';

                // Quick client-side check before calling the server
                const required = { name: 'your name', email: 'your email', phone: 'your phone number', subject: 'a subject', message: 'a message' };
                for (const key in required) {
                    if (!String(this.form[key]).trim()) this.errors[key] = 'Please enter ' + required[key] + '.';
                }
                if (!this.errors.email && !/^\S+@\S+\.\S+$/.test(this.form.email)) this.errors.email = 'Please enter a valid email address.';
                if (Object.keys(this.errors).length) return;

                this.sending = true;
                try {
                    const response = await fetch('/contact-messages', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify(this.form)
                    });

                    let result = {};
                    try { result = await response.json(); } catch (e) { /* non-JSON response */ }

                    if (response.status === 422 && result.errors) {
                        for (const key in result.errors) this.errors[key] = result.errors[key][0];
                        this.status = 'error';
                        this.message = 'Please check the highlighted fields and try again.';
                        return;
                    }
                    if (!response.ok) throw new Error(result.message || 'We could not send your message. Please try again.');

                    this.status = 'success';
                    this.form = { name: '', email: '', phone: '', subject: '', message: '' };
                } catch (err) {
                    this.status = 'error';
                    this.message = err.message || 'We could not send your message. Please try again.';
                } finally {
                    this.sending = false;
                }
            }
        }));
    });
</script>

</x-layouts.app>