<x-layouts.app title="About Us | FreshMark Dry Cleaners">

@php
    // Settings live in a key/value table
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
    $logoUrl      = $resolveUrl($cfg('logo_url'));

    $aboutHeading = $cfg('about_heading', 'Redefining garment care for the modern lifestyle.');
    $aboutIntro   = $cfg('about_description', $businessName . ' was born out of a simple need: a reliable, high-quality laundry service that fits into busy schedules. We blend traditional fabric care with modern technology to bring convenience to your door.');

    $galleryImages = [];
    foreach ([1, 2, 3, 4] as $n) {
        $u = $resolveUrl($cfg('about_gallery_url_' . $n));
        if ($u) $galleryImages[] = $u;
    }
    $galleryCount = count($galleryImages);

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }
    $orderHref = $isCustomer ? url('/dashboard') : url('/login');

    $values = [
        ['Uncompromising quality', 'Premium, industry-grade cleaning and careful inspection on every order for a superior finish.',
         '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'],
        ['Tracked, not guessed', 'Follow your garments in your dashboard, from pickup to washing, ironing and ready for delivery.',
         '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'],
        ['Time-saving convenience', 'Request an order in seconds. We collect from your door and bring it back pressed and packaged.',
         '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'],
        ['Eco-conscious care', 'Gentle, efficient machines and kinder detergents that look after your fabrics and the environment.',
         '<path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/>'],
    ];

    $bubbles = [[6, 18, 14, 0, 0], [16, 44, 19, 3, 0], [28, 12, 11, 6, 1], [40, 30, 16, 1, 0], [55, 54, 22, 8, 1], [68, 16, 12, 4, 1], [80, 38, 18, 2, 0], [92, 22, 13, 7, 1]];
    $wave = fn (string $fill) =>
        '<div class="fm-wave-wrap" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $h2Class    = 'font-extrabold tracking-[-0.025em] leading-[1.08] text-[#14163F]';
    $h2Style    = 'font-size: clamp(1.75rem, 5.4vw, 2.8rem);';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
    $imgBox     = 'relative overflow-hidden rounded-[3px] bg-[#CDEEF7]';
@endphp

<x-slot name="head">
    <meta name="description" content="Learn about {{ $businessName }}: a reliable, tech-enabled laundry and dry cleaning service in Kitengela with pickup, delivery and live order tracking.">
    <link rel="canonical" href="{{ url('/about') }}">
</x-slot>

<style>
    .fm-bubble {
        position: absolute; bottom: -80px; border-radius: 9999px; pointer-events: none;
        background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.95), rgba(255,255,255,.4) 20%, rgba(125,211,252,.16) 58%, rgba(14,165,198,.26));
        border: 1px solid rgba(255,255,255,.8);
        box-shadow: inset 0 -6px 12px rgba(14,165,198,.16);
        animation: fmRise var(--dur, 16s) ease-in-out infinite; will-change: transform;
    }
    @keyframes fmRise {
        0%   { transform: translate3d(0, 0, 0) scale(.7); opacity: 0; }
        10%  { opacity: .95; }
        50%  { transform: translate3d(14px, calc(var(--rise, -720px) * .5), 0) scale(1); }
        90%  { opacity: .6; }
        100% { transform: translate3d(-8px, var(--rise, -720px), 0) scale(1.05); opacity: 0; }
    }
    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(28px, 5vw, 60px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }
    .fm-js [data-reveal] { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; transition-delay: var(--rd, 0ms); }
    .fm-js [data-reveal].is-in { opacity: 1; transform: none; }
    .fm-zoom img { transition: transform .8s ease; }
    .fm-zoom:hover img { transform: scale(1.04); }
    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-js [data-reveal] { opacity: 1; transform: none; transition: none; }
        .fm-zoom img { transition: none; }
    }
</style>

<script>document.documentElement.classList.add('fm-js');</script>

<div class="w-full overflow-x-clip text-[#14163F] antialiased" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-white pt-28 sm:pt-36 pb-24 sm:pb-32">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -620px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 text-center" data-reveal>
            <p class="{{ $eyebrow }}">Our story</p>
            <h1 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.06]" style="font-size: clamp(2.1rem, 7.5vw, 3.8rem);">{{ $aboutHeading }}</h1>
            <p class="mt-5 text-base sm:text-lg leading-relaxed text-[#14163F]/70">{{ $aboutIntro }}</p>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#ffffff') !!}</div>
    </section>

    {{-- ================= MISSION & STANDARD ================= --}}
    <section class="bg-white py-14 sm:py-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 grid md:grid-cols-2 gap-10 lg:gap-20 items-center">

            <div class="relative" data-reveal>
                <span class="absolute -left-3 -bottom-3 w-full h-full rounded-[3px] bg-[#CDEEF7]" aria-hidden="true"></span>
                <div class="relative flex items-center justify-center aspect-[5/4] md:aspect-square rounded-[3px] bg-[#F4FBFD] border border-[#DDEFF6] overflow-hidden">
                    @foreach (array_slice($bubbles, 0, 5) as [$bx, $bs, $bd, $bl, $extra])
                        <span class="fm-bubble" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -420px; animation-delay: -{{ $bl }}s;"></span>
                    @endforeach
                    <div class="relative text-center px-6">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $businessName }} logo" class="h-16 w-auto object-contain mx-auto mb-4">
                        @else
                            <div class="w-16 h-16 rounded-[3px] bg-[#14163F] text-white flex items-center justify-center text-3xl font-bold mx-auto mb-4">{{ mb_substr($businessName, 0, 1) }}</div>
                        @endif
                        <h2 class="text-xl font-extrabold tracking-tight">{{ $businessName }}</h2>
                        <p class="mt-1 text-xs uppercase tracking-[0.18em] text-[#14163F]/45">Excellence in fabric care</p>
                    </div>
                </div>
            </div>

            <div class="space-y-9" data-reveal style="--rd: 120ms;">
                <div>
                    <p class="{{ $eyebrow }}">Our mission</p>
                    <p class="mt-3 text-[15px] sm:text-base leading-relaxed text-[#14163F]/70">
                        To give our customers their time back with a flawless, tech-enabled laundry experience. We handle every garment with precision so you always step out looking your best, without the hassle of a laundry day.
                    </p>
                </div>
                <div class="border-t border-[#14163F]/10 pt-9">
                    <p class="{{ $eyebrow }}">The standard</p>
                    <p class="mt-3 text-[15px] sm:text-base leading-relaxed text-[#14163F]/70">
                        We do not just wash clothes, we care for fabrics. From delicate silks to heavy drapery, our equipment and strict quality checks make sure every item comes back spotless, fresh and perfectly pressed.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= GALLERY ================= --}}
    @if ($galleryCount > 0)
        <section class="bg-[#F4FBFD] py-14 sm:py-24">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <div class="max-w-2xl" data-reveal>
                    <p class="{{ $eyebrow }}">Inside the facility</p>
                    <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">Clean spaces, careful hands</h2>
                    <p class="mt-4 text-base leading-relaxed text-[#14163F]/65">A glimpse into our workspace, our equipment and the way we handle your garments.</p>
                </div>

                <div class="mt-10">
                    @if ($galleryCount === 1)
                        <div class="{{ $imgBox }} fm-zoom aspect-[4/3] md:aspect-[16/9] max-w-4xl mx-auto" data-reveal>
                            <img src="{{ $galleryImages[0] }}" alt="Inside the {{ $businessName }} facility" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        </div>
                    @elseif ($galleryCount === 2)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-5">
                            @foreach ($galleryImages as $i => $img)
                                <div class="{{ $imgBox }} fm-zoom aspect-[4/3]" data-reveal style="--rd: {{ $i * 90 }}ms;">
                                    <img src="{{ $img }}" alt="Facility view {{ $i + 1 }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @elseif ($galleryCount === 3)
                        <div class="grid grid-cols-2 gap-3 sm:gap-5">
                            <div class="{{ $imgBox }} fm-zoom col-span-2 aspect-[16/10] sm:aspect-[16/8]" data-reveal>
                                <img src="{{ $galleryImages[0] }}" alt="Facility view 1" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            </div>
                            @foreach ([1, 2] as $k => $idx)
                                <div class="{{ $imgBox }} fm-zoom aspect-[4/3]" data-reveal style="--rd: {{ ($k + 1) * 90 }}ms;">
                                    <img src="{{ $galleryImages[$idx] }}" alt="Facility view {{ $idx + 1 }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="grid grid-cols-2 md:grid-cols-12 gap-3 sm:gap-5">
                            <div class="{{ $imgBox }} fm-zoom col-span-2 md:col-span-7 aspect-[16/10] md:aspect-auto md:h-[460px]" data-reveal>
                                <img src="{{ $galleryImages[0] }}" alt="Facility view 1" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            </div>
                            <div class="col-span-2 md:col-span-5 grid grid-cols-2 gap-3 sm:gap-5 md:grid-rows-2 md:h-[460px]">
                                <div class="{{ $imgBox }} fm-zoom col-span-2 aspect-[16/9] md:aspect-auto" data-reveal style="--rd: 90ms;">
                                    <img src="{{ $galleryImages[1] }}" alt="Facility view 2" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </div>
                                <div class="{{ $imgBox }} fm-zoom aspect-square md:aspect-auto" data-reveal style="--rd: 180ms;">
                                    <img src="{{ $galleryImages[2] }}" alt="Facility view 3" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </div>
                                <div class="{{ $imgBox }} fm-zoom aspect-square md:aspect-auto" data-reveal style="--rd: 270ms;">
                                    <img src="{{ $galleryImages[3] }}" alt="Facility view 4" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ================= VALUES ================= --}}
    <section class="bg-white py-14 sm:py-24">
        <div class="max-w-6xl mx-auto px-5 sm:px-8">
            <div class="max-w-2xl" data-reveal>
                <p class="{{ $eyebrow }}">Why choose us</p>
                <h2 class="mt-3 {{ $h2Class }}" style="{{ $h2Style }}">Four promises we <span class="text-[#0B8DB5]">keep</span></h2>
            </div>

            <ul class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($values as $i => [$title, $text, $icon])
                    <li class="relative border-t border-[#14163F]/15 pt-6" data-reveal style="--rd: {{ $i * 90 }}ms;">
                        <span class="absolute -top-px left-0 h-[2px] w-12 bg-[#0EA5C6]" aria-hidden="true"></span>
                        <span class="w-11 h-11 rounded-[3px] bg-[#E6F7FC] text-[#0B8DB5] flex items-center justify-center">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                        </span>
                        <h3 class="mt-4 text-lg font-extrabold tracking-tight">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ================= FINAL CALL ================= --}}
    <section class="relative overflow-hidden bg-[#14163F] text-white">
        <div class="absolute top-0 inset-x-0 rotate-180">{!! $wave('#ffffff') !!}</div>
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach (array_slice($bubbles, 0, 6) as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -520px; animation-delay: -{{ $bl }}s; opacity: .5;"></span>
            @endforeach
        </div>

        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 pt-24 sm:pt-28 pb-16 sm:pb-20 text-center" data-reveal>
            <h2 class="font-extrabold tracking-[-0.03em] leading-[1.08]" style="font-size: clamp(1.9rem, 6.5vw, 3.2rem);">
                Experience the <span class="text-[#7DD3F0]">difference</span>
            </h2>
            <p class="mt-4 text-white/70 text-base leading-relaxed">Take laundry off your to-do list. Request your first order and start earning loyalty points.</p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">Request an order</a>
                <a href="/services" class="inline-flex items-center justify-center h-12 px-7 rounded-[3px] border border-white/35 hover:bg-white hover:text-[#14163F] text-white text-sm font-semibold transition">View services</a>
            </div>
        </div>
    </section>
</div>

<script>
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
</script>

</x-layouts.app>