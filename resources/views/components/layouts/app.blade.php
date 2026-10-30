@props(['title' => 'FreshMark Dry Cleaners'])

@php
    /* ---------- Settings (key/value table) ---------- */
    $cfgData = [];
    try {
        $cfgData = \Illuminate\Support\Facades\DB::table('settings')->pluck('value', 'key')->all();
    } catch (\Throwable $e) {
        $cfgData = [];
    }
    $cfg = fn (string $key, $default = null) => (isset($cfgData[$key]) && trim((string) $cfgData[$key]) !== '') ? $cfgData[$key] : $default;

    $resolveUrl = function ($path) {
        if (! $path) return null;
        if (preg_match('#^(https?:)?//#', $path)) return $path;
        if (str_starts_with($path, '/')) return url($path);
        return asset('storage/' . ltrim($path, '/'));
    };

    $businessName = (string) $cfg('business_name', 'FreshMark Dry Cleaners');
    $brandMain    = \Illuminate\Support\Str::before($businessName, ' ');
    $brandSub     = trim(\Illuminate\Support\Str::after($businessName, ' '));
    if ($brandSub === $brandMain) $brandSub = '';

    $logoUrl  = $resolveUrl($cfg('logo_url'));
    $phone    = (string) $cfg('contact_phone', '0729 998 509');
    $email    = (string) $cfg('contact_email', $cfg('support_email', 'info@freshmarkdrycleaners.co.ke'));
    $address  = (string) $cfg('contact_address', '');
    $hours    = (string) $cfg('business_hours', '');

    $phoneDigits = preg_replace('/\D/', '', $phone);
    $phoneTel    = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;

    $waRaw = preg_replace('/\D/', '', (string) $cfg('whatsapp_number', $phone));
    $waNum = str_starts_with($waRaw, '0') ? '254' . substr($waRaw, 1) : $waRaw;
    $waUrl = $waNum ? 'https://wa.me/' . $waNum : null;

    $socials = array_filter([
        'Facebook'  => $cfg('social_facebook', $cfg('facebook_url')),
        'Instagram' => $cfg('social_instagram', $cfg('instagram_url')),
        'TikTok'    => $cfg('social_tiktok', $cfg('tiktok_url')),
        'X'         => $cfg('social_x', $cfg('twitter_url')),
    ]);
    $socialIcons = [
        'Facebook'  => '<path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>',
        'Instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><path d="M17.5 6.5h.01"/>',
        'TikTok'    => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'X'         => '<path d="M4 4l6.5 8.5L4 20h2l5.4-6.2L16 20h4l-6.9-9L19.5 4h-2l-5 5.7L8 4z"/>',
    ];

    /* ---------- Customer state ---------- */
    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }
    $orderHref = $isCustomer ? url('/dashboard') : url('/login');

    /* ---------- Navigation ---------- */
    $nav = [
        ['Home',     url('/'),         request()->is('/')],
        ['Services', url('/services'), request()->is('services', 'services/*', 'service')],
        ['About Us', url('/about'),    request()->is('about')],
        ['Contact',  url('/contact'),  request()->is('contact')],
    ];

    /* ---------- Footer: real services ---------- */
    $footerServices = collect([]);
    try {
        $footerServices = \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->limit(5)->get(['id', 'name']);
    } catch (\Throwable $e) {
        $footerServices = collect([]);
    }

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $plBubbles = [[8, 22, 15, 0, 0], [22, 12, 11, 5, 1], [38, 34, 19, 2, 0], [54, 16, 13, 7, 1], [68, 28, 17, 1, 0], [84, 14, 12, 4, 1], [93, 24, 16, 9, 0]];

    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-11 px-6 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    {{-- Pages add their own SEO tags through <x-slot name="head"> --}}
    {{ $head ?? '' }}

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN (swap for your compiled app.css when you go live) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }

        /* Bubbles (menu + footer) */
        .pl-bubble {
            position: absolute; bottom: -60px; border-radius: 9999px; pointer-events: none;
            background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.9), rgba(255,255,255,.35) 20%, rgba(125,211,252,.14) 58%, rgba(14,165,198,.24));
            border: 1px solid rgba(255,255,255,.55);
            animation: plRise var(--dur, 16s) ease-in-out infinite;
            will-change: transform;
        }
        @keyframes plRise {
            0%   { transform: translate3d(0, 0, 0) scale(.7); opacity: 0; }
            10%  { opacity: .9; }
            50%  { transform: translate3d(12px, calc(var(--rise, -520px) * .5), 0) scale(1); }
            90%  { opacity: .5; }
            100% { transform: translate3d(-8px, var(--rise, -520px), 0) scale(1.05); opacity: 0; }
        }

        /* Light that runs along the edge of the header and footer */
        .pl-line {
            background: linear-gradient(90deg, transparent, #0EA5C6, #7DD3F0, transparent);
            background-size: 200% 100%;
            animation: plLine 6s linear infinite;
        }
        @keyframes plLine { from { background-position: 200% 0; } to { background-position: -200% 0; } }

        /* Mobile menu links slide in one after another */
        .pl-link { animation: plIn .55s cubic-bezier(.2, .7, .2, 1) both; animation-delay: calc(var(--i) * 70ms + 120ms); }
        @keyframes plIn { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }

        .pl-watermark { -webkit-text-stroke: 1.5px rgba(255,255,255,.07); color: transparent; }

        @media (prefers-reduced-motion: reduce) {
            .pl-bubble, .pl-line, .pl-link { animation: none !important; }
            .pl-bubble { display: none; }
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased text-[#14163F] bg-white">

<div class="min-h-screen flex flex-col"
     x-data="publicLayoutData()"
     x-effect="document.body.classList.toggle('overflow-hidden', open)"
     @keydown.escape.window="open = false"
     @resize.window="if (window.innerWidth >= 768) open = false"
     @scroll.window.passive="scrolled = window.scrollY > 12">

    {{-- ================= HEADER ================= --}}
    <header class="fixed inset-x-0 top-0 z-50 backdrop-blur-md transition-all duration-300"
            :class="scrolled ? 'bg-white/95 shadow-[0_12px_30px_-20px_rgba(20,22,63,0.4)]' : 'bg-white/75'">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4 transition-all duration-300"
                 :class="scrolled ? 'h-[72px] sm:h-20' : 'h-[72px] sm:h-24'">

                {{-- Logo --}}
                <a href="{{ url('/') }}" class="shrink-0 flex items-center" aria-label="{{ $businessName }} home">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $businessName }}" class="w-auto object-contain transition-all duration-300 max-w-[190px] sm:max-w-[230px]"
                            :class="scrolled ? 'h-11 sm:h-12' : 'h-12 sm:h-14'">
                    @else
                        <span class="flex items-center gap-2.5">
                            <span class="relative flex items-center justify-center rounded-[3px] bg-[#14163F] text-white transition-all duration-300"
                                :class="scrolled ? 'w-11 h-11' : 'w-12 h-12 sm:w-[52px] sm:h-[52px]'">
                                <svg class="w-6 h-6 text-[#7DD3F0]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/></svg>
                            </span>
                            <span class="leading-none">
                                <span class="block font-extrabold tracking-tight text-[#14163F] text-xl sm:text-2xl">{{ $brandMain }}<span class="text-[#0EA5C6]">.</span></span>
                                @if ($brandSub)
                                    <span class="block mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#14163F]/50">{{ $brandSub }}</span>
                                @endif
                            </span>
                        </span>
                    @endif
                </a>

                {{-- Desktop navigation --}}
                <nav class="hidden md:flex items-center gap-8 lg:gap-10" aria-label="Main">
                    @foreach ($nav as [$label, $href, $active])
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                            class="group relative py-2 text-sm transition-colors {{ $active ? 'font-bold text-[#14163F]' : 'font-medium text-[#14163F]/65 hover:text-[#14163F]' }}">
                            {{ $label }}
                            <span class="absolute left-0 -bottom-0.5 h-[2px] bg-[#0EA5C6] transition-all duration-300 {{ $active ? 'w-full' : 'w-0 group-hover:w-full' }}"></span>
                        </a>
                    @endforeach
                </nav>

                {{-- Desktop actions --}}
                <div class="hidden md:flex items-center gap-3">
                    @if ($isCustomer)
                        <a href="{{ url('/dashboard') }}" class="{{ $btnPrimary }}">My dashboard</a>
                    @else
                        <a href="{{ url('/login') }}" class="px-3 h-11 inline-flex items-center text-sm font-semibold text-[#14163F] hover:text-[#0B8DB5] transition-colors">Sign in</a>
                        <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">Request an order</a>
                    @endif
                </div>

                {{-- Mobile menu button --}}
                <button type="button" @click="open = !open"
                    class="md:hidden relative shrink-0 w-11 h-11 rounded-[3px] border border-[#14163F]/15 bg-white"
                    :aria-expanded="open" aria-controls="mobileMenu" :aria-label="open ? 'Close menu' : 'Open menu'">
                    <span class="absolute left-3 right-3 h-0.5 rounded bg-[#14163F] transition-all duration-300"
                        :class="open ? 'top-[21px] rotate-45' : 'top-[14px]'"></span>
                    <span class="absolute top-[21px] left-3 h-0.5 rounded bg-[#0EA5C6] transition-all duration-300"
                        :class="open ? 'right-3 opacity-0' : 'right-6'"></span>
                    <span class="absolute left-3 right-3 h-0.5 rounded bg-[#14163F] transition-all duration-300"
                        :class="open ? 'top-[21px] -rotate-45' : 'top-[28px]'"></span>
                </button>
            </div>
        </div>

        <div class="pl-line h-[2px] w-full" aria-hidden="true"></div>
    </header>

    {{-- ================= MOBILE MENU ================= --}}
    <div id="mobileMenu" x-show="open" x-cloak style="display: none;"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="md:hidden fixed inset-0 z-40 pt-[74px] overflow-y-auto bg-gradient-to-b from-[#DDF3FA] via-[#EAF8FC] to-white">

        <div class="absolute inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
            @foreach ($plBubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="pl-bubble" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -640px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative min-h-full flex flex-col px-6 pt-8 pb-[max(2rem,env(safe-area-inset-bottom))]">
            <nav aria-label="Mobile">
                <ul class="divide-y divide-[#14163F]/10 border-y border-[#14163F]/10">
                    @foreach ($nav as $i => [$label, $href, $active])
                        <li class="pl-link" style="--i: {{ $i }};">
                            <a href="{{ $href }}" @click="open = false" @if ($active) aria-current="page" @endif
                                class="flex items-center justify-between gap-4 py-4 min-h-[64px]">
                                <span class="flex items-baseline gap-4">
                                    <span class="text-xs font-bold tabular-nums text-[#0B8DB5]">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="text-[1.7rem] font-extrabold tracking-tight {{ $active ? 'text-[#0B8DB5]' : 'text-[#14163F]' }}">{{ $label }}</span>
                                </span>
                                <svg class="w-5 h-5 {{ $active ? 'text-[#0B8DB5]' : 'text-[#14163F]/30' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="mt-8 space-y-3 pl-link" style="--i: 4;">
                @if ($isCustomer)
                    <a href="{{ url('/dashboard') }}" @click="open = false" class="{{ $btnPrimary }} w-full h-12">My dashboard</a>
                @else
                    <a href="{{ $orderHref }}" @click="open = false" class="{{ $btnPrimary }} w-full h-12">Request an order</a>
                    <a href="{{ url('/login') }}" @click="open = false" class="inline-flex items-center justify-center w-full h-12 rounded-[3px] bg-white border border-[#14163F]/20 text-[#14163F] text-sm font-semibold">Sign in</a>
                @endif
            </div>

            <div class="mt-auto pt-10 pl-link" style="--i: 5;">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]">Talk to us</p>
                <a href="tel:{{ $phoneTel }}" class="mt-1 block text-xl font-extrabold tracking-tight text-[#14163F]">{{ $phone }}</a>
                @if ($hours)<p class="mt-1 text-sm text-[#14163F]/60">{{ $hours }}</p>@endif
            </div>
        </div>
    </div>

    {{-- ================= MAIN ================= --}}
    <main class="flex-grow pt-[74px] sm:pt-24">
        {{ $slot }}
    </main>

    {{-- ================= FOOTER ================= --}}
    <footer class="relative overflow-hidden bg-[#0E1030] text-white">
        <div class="pl-line h-[2px] w-full" aria-hidden="true"></div>

        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($plBubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="pl-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd + 4 }}s; --rise: -620px; animation-delay: -{{ $bl }}s; opacity: .4;"></span>
            @endforeach
        </div>

        <div class="relative max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 pt-14 sm:pt-20 pb-6">
            <div class="grid grid-cols-2 lg:grid-cols-12 gap-x-6 gap-y-10 lg:gap-8">

                {{-- Brand --}}
                <div class="col-span-2 lg:col-span-4">
                    <a href="{{ url('/') }}" class="inline-flex items-center" aria-label="{{ $businessName }} home">
                        @if ($logoUrl)
                            <span class="inline-flex rounded-[3px] bg-white px-3 py-2">
                                <img src="{{ $logoUrl }}" alt="{{ $businessName }}" class="h-12 w-auto object-contain max-w-[220px]">
                            </span>
                        @else
                            <span class="flex items-center gap-2.5">
                                <span class="w-12 h-12 rounded-[3px] bg-white text-[#14163F] flex items-center justify-center">
                                    <svg class="w-6 h-6 text-[#0B8DB5]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/></svg>
                                </span>
                                <span class="leading-none">
                                    <span class="block font-extrabold tracking-tight text-2xl">{{ $brandMain }}<span class="text-[#7DD3F0]">.</span></span>
                                    @if ($brandSub)<span class="block mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-white/50">{{ $brandSub }}</span>@endif
                                </span>
                            </span>
                        @endif
                    </a>

                    <p class="mt-5 max-w-sm text-[15px] leading-relaxed text-white/65">
                        Laundry and dry cleaning collected from your door, cleaned with care and tracked at every stage until it is back with you.
                    </p>

                    @if (count($socials))
                        <ul class="mt-6 flex gap-2">
                            @foreach ($socials as $name => $link)
                                <li>
                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $name }}"
                                        class="w-11 h-11 rounded-[3px] border border-white/15 hover:border-[#7DD3F0] hover:text-[#7DD3F0] flex items-center justify-center text-white/75 transition-colors">
                                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $socialIcons[$name] !!}</svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Explore --}}
                <div class="lg:col-span-2 lg:col-start-6">
                    <h4 class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#7DD3F0]">Explore</h4>
                    <ul class="mt-5 space-y-1">
                        @foreach ($nav as [$label, $href, $active])
                            <li><a href="{{ $href }}" class="inline-block py-1.5 text-[15px] text-white/70 hover:text-white transition-colors">{{ $label }}</a></li>
                        @endforeach
                        <li><a href="{{ $orderHref }}" class="inline-block py-1.5 text-[15px] text-white/70 hover:text-white transition-colors">{{ $isCustomer ? 'My dashboard' : 'Client portal' }}</a></li>
                    </ul>
                </div>

                {{-- Services --}}
                <div class="lg:col-span-2">
                    <h4 class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#7DD3F0]">Services</h4>
                    <ul class="mt-5 space-y-1">
                        @forelse ($footerServices as $svc)
                            <li><a href="{{ url('/service?id=' . $svc->id) }}" class="inline-block py-1.5 text-[15px] text-white/70 hover:text-white transition-colors">{{ $svc->name }}</a></li>
                        @empty
                            <li><a href="{{ url('/services') }}" class="inline-block py-1.5 text-[15px] text-white/70 hover:text-white transition-colors">All services</a></li>
                        @endforelse
                        @if ($footerServices->count())
                            <li><a href="{{ url('/services') }}" class="inline-block py-1.5 text-[15px] font-semibold text-[#7DD3F0] hover:text-white transition-colors">All services &rarr;</a></li>
                        @endif
                    </ul>
                </div>

                {{-- Contact + newsletter --}}
                <div class="col-span-2 lg:col-span-3">
                    <h4 class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#7DD3F0]">Contact</h4>
                    <ul class="mt-5 space-y-3 text-[15px]">
                        <li>
                            <a href="tel:{{ $phoneTel }}" class="inline-flex items-center gap-3 text-white/80 hover:text-white transition-colors">
                                <svg class="w-4 h-4 shrink-0 text-[#7DD3F0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.8 19.8 0 01-8.63-3.07 19.5 19.5 0 01-6-6A19.8 19.8 0 012.12 4.18 2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg>
                                {{ $phone }}
                            </a>
                        </li>
                        <li>
                            <a href="mailto:{{ $email }}" class="inline-flex items-start gap-3 text-white/80 hover:text-white transition-colors break-all">
                                <svg class="w-4 h-4 mt-1 shrink-0 text-[#7DD3F0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                {{ $email }}
                            </a>
                        </li>
                        @if ($address)
                            <li class="flex items-start gap-3 text-white/70">
                                <svg class="w-4 h-4 mt-1 shrink-0 text-[#7DD3F0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                {{ $address }}
                            </li>
                        @endif
                        @if ($hours)
                            <li class="flex items-start gap-3 text-white/70">
                                <svg class="w-4 h-4 mt-1 shrink-0 text-[#7DD3F0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                                {{ $hours }}
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Newsletter --}}
            <div class="mt-12 sm:mt-14 pt-8 border-t border-white/10 grid lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-6">
                    <h4 class="text-lg sm:text-xl font-extrabold tracking-tight">Fresh offers, straight to your inbox</h4>
                    <p class="mt-1 text-sm text-white/60">Join our newsletter for laundry discounts and updates. No spam.</p>
                </div>

                <div class="lg:col-span-6">
                    <form @submit.prevent="handleNewsletterSubmit" class="flex flex-col sm:flex-row gap-2">
                        <label for="newsletterEmail" class="sr-only">Email address</label>
                        <input id="newsletterEmail" type="email" required autocomplete="email" placeholder="Your email address" x-model="newsletterEmail"
                            class="flex-1 min-w-0 h-12 rounded-[3px] bg-white/5 border border-white/15 text-white placeholder-white/40 text-sm px-4 outline-none focus:bg-white/10 focus:border-[#7DD3F0] transition-colors">
                        <button type="submit" :disabled="isSubscribing"
                            class="inline-flex items-center justify-center gap-2 h-12 px-6 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition disabled:opacity-60">
                            <span x-text="isSubscribing ? 'Subscribing...' : 'Subscribe'"></span>
                        </button>
                    </form>
                    <p x-show="newsletterMsg.text" x-cloak style="display: none;" x-text="newsletterMsg.text" role="status"
                        class="mt-2 text-xs font-medium" :class="newsletterMsg.type === 'success' ? 'text-emerald-300' : 'text-rose-300'"></p>
                </div>
            </div>

            {{-- Bottom bar --}}
            <div class="mt-10 pt-6 border-t border-white/10 flex flex-col-reverse sm:flex-row items-start sm:items-center justify-between gap-4">
                <p class="text-xs text-white/45">&copy; {{ date('Y') }} {{ $businessName }}. All rights reserved.</p>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                    <a href="{{ url('/privacy') }}" class="text-xs text-white/55 hover:text-white transition-colors">Privacy Policy</a>
                    <a href="{{ url('/terms') }}" class="text-xs text-white/55 hover:text-white transition-colors">Terms of Service</a>
                    <button type="button" @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex items-center gap-2 h-9 px-3 rounded-[3px] border border-white/15 hover:border-[#7DD3F0] text-xs font-semibold text-white/80 hover:text-white transition-colors">
                        Back to top
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Giant faint wordmark --}}
        <div class="relative select-none pointer-events-none overflow-hidden h-[16vw] sm:h-[13vw] max-h-[190px]" aria-hidden="true">
            <p class="pl-watermark absolute inset-x-0 -bottom-[2.4vw] text-center font-extrabold tracking-[-0.04em] leading-none whitespace-nowrap" style="font-size: clamp(3.5rem, 19vw, 15rem);">{{ $brandMain }}</p>
        </div>
    </footer>

    {{-- ================= FLOATING WHATSAPP ================= --}}
    @if ($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
            class="group fixed right-4 sm:right-6 z-40 bg-[#25D366] hover:bg-[#20BD5A] text-white w-14 h-14 rounded-full shadow-[0_12px_28px_-10px_rgba(0,0,0,0.45)] hover:-translate-y-1 transition flex items-center justify-center"
            style="bottom: max(1.25rem, env(safe-area-inset-bottom));"
            aria-label="Chat with us on WhatsApp">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span class="hidden sm:block absolute right-full mr-3 bg-white text-[#14163F] text-xs font-semibold px-3 py-1.5 rounded-[3px] shadow border border-slate-100 opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-nowrap">Chat with us</span>
        </a>
    @endif

    <!-- Cookie Consent Banner -->
    <x-cookie-consent-banner />
</div>

<!-- Alpine.js for interactivity -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script>
    function publicLayoutData() {
        return {
            open: false,
            scrolled: false,
            newsletterEmail: '',
            isSubscribing: false,
            newsletterMsg: { type: '', text: '' },

            init() {
                this.scrolled = window.scrollY > 12;
            },

            async handleNewsletterSubmit() {
                this.isSubscribing = true;
                this.newsletterMsg = { type: '', text: '' };

                try {
                    const response = await fetch('/api/newsletter-subscriptions', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({ email: this.newsletterEmail })
                    });

                    let data = {};
                    try { data = await response.json(); } catch (_) { /* non-JSON response */ }

                    if (!response.ok) {
                        throw new Error(data.message || 'Failed to subscribe. Please try again.');
                    }

                    this.newsletterMsg = { type: 'success', text: 'Thank you for subscribing!' };
                    this.newsletterEmail = '';
                } catch (err) {
                    this.newsletterMsg = { type: 'error', text: err.message };
                } finally {
                    this.isSubscribing = false;
                }
            }
        }
    }
</script>
</body>
</html>