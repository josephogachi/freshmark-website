<x-layouts.app title="Our Services | FreshMark Dry Cleaners">

@php
    $resolveUrl = function ($path) {
        if (! $path) return null;
        if (preg_match('#^(https?:)?//#', $path)) return $path;
        if (str_starts_with($path, '/')) return url($path);
        return asset('storage/' . ltrim($path, '/'));
    };

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }
    $orderHref = $isCustomer ? url('/dashboard') : url('/login');

    // Use the list the route provides; fall back to the database
    $list = collect([]);
    try {
        $list = isset($services) ? collect($services) : \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->get();
    } catch (\Throwable $e) {
        \Log::error('Services page load failed: ' . $e->getMessage());
    }

    // Starting price per service
    $minPrices = collect([]);
    try {
        $ruleKey = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') ? 'service_type_id' : 'service_id';
        $minPrices = \Illuminate\Support\Facades\DB::table('pricing_rules')
            ->select($ruleKey, \Illuminate\Support\Facades\DB::raw('MIN(price) as min_price'))
            ->groupBy($ruleKey)
            ->pluck('min_price', $ruleKey);
    } catch (\Throwable $e) {
        $minPrices = collect([]);
    }

    $phone       = (string) (\App\Models\Setting::where('key', 'contact_phone')->value('value') ?: '0729 998 509');
    $phoneDigits = preg_replace('/\D/', '', $phone);
    $phoneTel    = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;

    $tints = ['#DDF2F9', '#E3F6EF', '#EAF0FB', '#E6F7FC'];
    $iconFor = function ($name) {
        $n = strtolower((string) $name);
        if (str_contains($n, 'iron'))                                   return '<path d="M3 17h18l-2-8a4 4 0 00-4-3H9a6 6 0 00-6 6z"/><path d="M7 13h6"/>';
        if (str_contains($n, 'duvet') || str_contains($n, 'bed'))       return '<path d="M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6M3 15h18M7 10V7a2 2 0 012-2h6a2 2 0 012 2v3"/>';
        if (str_contains($n, 'carpet') || str_contains($n, 'rug'))      return '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>';
        if (str_contains($n, 'sofa') || str_contains($n, 'uphol'))      return '<path d="M5 11V8a2 2 0 012-2h10a2 2 0 012 2v3M3 13a2 2 0 014 0v2h10v-2a2 2 0 014 0v4H3zM6 17v2M18 17v2"/>';
        if (str_contains($n, 'dry'))                                    return '<path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4z"/>';
        return '<path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/>';
    };

    $bubbles      = [[6, 18, 14, 0, 0], [16, 44, 19, 3, 0], [28, 12, 11, 6, 1], [40, 30, 16, 1, 0], [55, 54, 22, 8, 1], [68, 16, 12, 4, 1], [80, 38, 18, 2, 0], [92, 22, 13, 7, 1]];
    $tileBubbles  = [[12, 20, 9, 0], [38, 12, 7, 2], [62, 26, 11, 1], [84, 14, 8, 3]];
    $wave = fn (string $fill) =>
        '<div class="fm-wave-wrap" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';
@endphp

<x-slot name="head">
    <meta name="description" content="Laundry, dry cleaning, ironing and duvet cleaning in Kitengela. See every service with starting prices and turnaround times.">
    <link rel="canonical" href="{{ url('/services') }}">
</x-slot>

<style>
    [x-cloak] { display: none !important; }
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
    .fm-blob { position: absolute; border-radius: 9999px; filter: blur(46px); opacity: .5; pointer-events: none; animation: fmBlob 26s ease-in-out infinite alternate; will-change: transform; }
    @keyframes fmBlob { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(var(--bx, 60px), var(--by, -40px), 0) scale(1.18); } }
    .fm-fill { position: absolute; inset: 0; z-index: 0; pointer-events: none; background: linear-gradient(to top, #CDEEF7, #EAF8FC); transform: translateY(101%); transition: transform .6s cubic-bezier(.3, .7, .2, 1); }
    .fm-card:hover .fm-fill, .fm-card:focus-visible .fm-fill { transform: translateY(0); }
    .fm-js [data-reveal] { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; transition-delay: var(--rd, 0ms); }
    .fm-js [data-reveal].is-in { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave, .fm-blob { animation: none !important; }
        .fm-bubble { display: none; }
        .fm-fill { transition: none; }
        .fm-js [data-reveal] { opacity: 1; transform: none; transition: none; }
    }
</style>

<script>document.documentElement.classList.add('fm-js');</script>

<div class="w-full overflow-x-clip text-[#14163F] antialiased" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-[#E4F6FB] pt-28 sm:pt-36 pb-24 sm:pb-32">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -620px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 text-center" data-reveal>
            <p class="{{ $eyebrow }}">Our services</p>
            <h1 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.06]" style="font-size: clamp(2.2rem, 8vw, 4rem);">
                A wide range of <span class="text-[#0B8DB5]">garment care</span>
            </h1>
            <p class="mt-5 text-base sm:text-lg leading-relaxed text-[#14163F]/70">
                From everyday washing to delicate dry cleaning, every item is cleaned with care and returned fresh, pressed and ready to wear.
            </p>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#F4FBFD') !!}</div>
    </section>

    {{-- ================= SERVICE GRID ================= --}}
    <section class="relative overflow-hidden bg-[#F4FBFD] pt-6 sm:pt-10 pb-20 sm:pb-28">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            <span class="fm-blob" style="left:-8%; top:10%; width:320px; height:320px; background:#BFE9F6; --bx:80px; --by:-40px;"></span>
            <span class="fm-blob" style="right:-10%; top:48%; width:360px; height:360px; background:#CFF1E6; --bx:-70px; --by:60px; animation-duration:31s;"></span>
        </div>

        <div class="relative max-w-6xl mx-auto px-5 sm:px-8">
            @if ($list->isEmpty())
                <div class="max-w-xl mx-auto text-center bg-white border border-[#DDEFF6] rounded-[3px] p-10" data-reveal>
                    <h2 class="text-xl font-extrabold tracking-tight">Catalogue update in progress</h2>
                    <p class="mt-2 text-[15px] text-[#14163F]/65">Our services are being refreshed. Please check back shortly, or call us on {{ $phone }}.</p>
                </div>
            @else
                <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    @foreach ($list as $i => $svc)
                        @php
                            $img  = $resolveUrl($svc->image_url ?? $svc->image_path ?? null);
                            $from = isset($minPrices[$svc->id]) ? (float) $minPrices[$svc->id] : null;
                            $turn = $svc->turnaround_time ?? (! empty($svc->turnaround_hours) ? $svc->turnaround_hours . ' hr turnaround' : null);
                            $desc = $svc->description ?: 'Careful cleaning for your garments, returned fresh, clean and perfectly preserved.';
                        @endphp
                        <li data-reveal style="--rd: {{ ($i % 3) * 80 }}ms;">
                            <a href="/service?id={{ $svc->id }}"
                                class="fm-card group relative h-full flex flex-col overflow-hidden rounded-[3px] bg-white border border-white shadow-[0_18px_38px_-26px_rgba(11,141,181,0.7)] hover:-translate-y-1 transition-transform duration-300 outline-none focus-visible:ring-2 focus-visible:ring-[#0EA5C6]">

                                <span class="fm-fill"></span>

                                <div class="relative z-10 aspect-[16/11] overflow-hidden">
                                    @if ($img)
                                        <img src="{{ $img }}" alt="{{ $svc->name }} in Kitengela" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                    @else
                                        <div class="relative w-full h-full overflow-hidden" style="background: {{ $tints[$i % 4] }};">
                                            <span class="absolute -right-10 -top-10 w-44 h-44 rounded-full border-[16px] border-white/70"></span>
                                            @foreach ($tileBubbles as [$tx, $ts, $td, $tl])
                                                <span class="fm-bubble" style="left: {{ $tx }}%; width: {{ $ts }}px; height: {{ $ts }}px; --dur: {{ $td }}s; --rise: -230px; bottom: -30px; animation-delay: -{{ $tl }}s;"></span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <span class="absolute left-3 top-3 rounded-[2px] bg-white/90 px-2 py-0.5 text-[11px] font-bold tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="absolute right-3 bottom-3 w-10 h-10 rounded-[3px] bg-white/95 text-[#0B8DB5] flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconFor($svc->name) !!}</svg>
                                    </span>
                                </div>

                                <div class="relative z-10 flex-1 flex flex-col p-5">
                                    <h2 class="text-lg sm:text-xl font-extrabold tracking-tight">{{ $svc->name }}</h2>
                                    <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65 line-clamp-3">{{ \Illuminate\Support\Str::limit($desc, 140) }}</p>

                                    <div class="mt-auto pt-5 flex items-center justify-between gap-3">
                                        <div class="flex flex-wrap gap-2">
                                            @if ($from)
                                                <span class="rounded-[2px] bg-[#E6F7FC] group-hover:bg-white px-2.5 py-1 text-xs font-semibold text-[#0B7A9E] transition-colors">From KES {{ number_format($from) }}</span>
                                            @endif
                                            @if ($turn)
                                                <span class="rounded-[2px] bg-[#F1F3F9] group-hover:bg-white px-2.5 py-1 text-xs font-semibold text-[#14163F]/65 transition-colors">{{ $turn }}</span>
                                            @endif
                                        </div>
                                        <span class="shrink-0 inline-flex items-center gap-1.5 text-xs font-semibold text-[#14163F] group-hover:text-[#0B8DB5] transition-colors">
                                            Details
                                            <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- ================= FINAL CALL ================= --}}
    <section class="relative overflow-hidden bg-[#14163F] text-white">
        <div class="absolute top-0 inset-x-0 rotate-180">{!! $wave('#F4FBFD') !!}</div>
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach (array_slice($bubbles, 0, 6) as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -520px; animation-delay: -{{ $bl }}s; opacity: .5;"></span>
            @endforeach
        </div>

        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 pt-24 sm:pt-28 pb-16 sm:pb-20 text-center" data-reveal>
            <h2 class="font-extrabold tracking-[-0.03em] leading-[1.08]" style="font-size: clamp(1.9rem, 6.5vw, 3.2rem);">
                Ready for <span class="text-[#7DD3F0]">fresh</span> laundry?
            </h2>
            <p class="mt-4 text-white/70 text-base leading-relaxed">Request an order from your dashboard and we will collect it from your door.</p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ $orderHref }}" class="{{ $btnPrimary }}">Request an order</a>
                <a href="tel:{{ $phoneTel }}" class="inline-flex items-center justify-center h-12 px-7 rounded-[3px] border border-white/35 hover:bg-white hover:text-[#14163F] text-white text-sm font-semibold transition">Call {{ $phone }}</a>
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