<x-layouts.app title="Sign in | FreshMark Dry Cleaners">

@php
    /* ---- Look and feel: same tokens as the homepage ---- */
    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed';
    $btnGhost   = 'inline-flex items-center justify-center gap-2.5 h-12 px-7 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';
    $field      = 'w-full h-12 px-4 rounded-[3px] bg-white border border-[#14163F]/15 text-sm font-medium text-[#14163F] placeholder:text-[#14163F]/35 outline-none transition focus:border-[#0EA5C6] focus:ring-2 focus:ring-[#0EA5C6]/25';
    $label      = 'block mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14163F]/60';

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $bubbles = [
        [8, 20, 15, 0, 0], [20, 46, 20, 3, 0], [34, 14, 12, 6, 1], [48, 34, 17, 1, 0],
        [60, 58, 23, 8, 1], [72, 18, 13, 4, 1], [84, 40, 19, 2, 0], [92, 16, 11, 7, 1],
    ];
    $bubblesLight = [[12, 22, 15, 0, 0], [40, 14, 12, 4, 1], [66, 40, 20, 2, 0], [90, 18, 13, 6, 0]];

    $perks = [
        ['Follow every order', 'See each stage from requested to ready, right in your dashboard.'],
        ['Earn loyalty points', 'Collect points on paid orders and redeem them from KES 200.'],
        ['Pickup and delivery', 'We collect from your door within 8 km of Kitengela Town.'],
    ];
@endphp

<x-slot name="head">
    <meta name="robots" content="noindex, follow">
</x-slot>

<style>
    [x-cloak] { display: none !important; }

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

    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(28px, 5vw, 56px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }

    .fm-rise { animation: fmIn .7s ease both; }
    @keyframes fmIn { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave, .fm-rise { animation: none !important; }
        .fm-bubble { display: none; }
    }
</style>

<div class="min-h-screen w-full lg:grid lg:grid-cols-2 text-[#14163F] antialiased" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    {{-- ============ Brand panel (desktop) ============ --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-[#14163F] text-white p-12 xl:p-16">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -820px; animation-delay: -{{ $bl }}s; opacity: .5;"></span>
            @endforeach
        </div>

        <a href="/" class="relative inline-flex items-center gap-2 text-lg font-extrabold tracking-tight">
            <svg class="w-5 h-5 text-[#7DD3F0]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/></svg>
            FreshMark
        </a>

        <div class="relative max-w-md">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#9FDDF0]">Welcome back</p>
            <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.05]" style="font-size: clamp(2.2rem, 3.6vw, 3.4rem);">
                Your laundry, <span class="text-[#7DD3F0]">handled.</span>
            </h2>
            <p class="mt-4 text-base leading-relaxed text-white/65">Sign in to request an order, track it, and manage your profile.</p>

            <ul class="mt-9 space-y-5">
                @foreach ($perks as [$pt, $pd])
                    <li class="flex gap-3.5">
                        <span class="shrink-0 w-8 h-8 rounded-[3px] bg-white/10 text-[#7DD3F0] flex items-center justify-center">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div>
                            <p class="text-[15px] font-bold tracking-tight">{{ $pt }}</p>
                            <p class="mt-0.5 text-sm leading-relaxed text-white/60">{{ $pd }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="relative text-sm text-white/50">Laundry &amp; dry cleaning in Kitengela</p>
    </aside>

    {{-- ============ Form side ============ --}}
    <main class="relative flex items-center justify-center overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-white px-5 sm:px-8 py-14 sm:py-20 min-h-screen lg:min-h-0">

        <div class="absolute inset-0 pointer-events-none lg:hidden" aria-hidden="true">
            @foreach ($bubblesLight as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -760px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative w-full max-w-md fm-rise">

            <a href="/" class="lg:hidden mb-6 inline-flex items-center gap-2 text-lg font-extrabold tracking-tight text-[#14163F]">
                <svg class="w-5 h-5 text-[#0B8DB5]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5s6.5 7 6.5 11.5a6.5 6.5 0 11-13 0C5.5 9.5 12 2.5 12 2.5z"/></svg>
                FreshMark
            </a>

            <div class="relative">
                <span class="absolute -left-2 -bottom-2 w-full h-full rounded-[3px] bg-[#CDEEF7] hidden sm:block" aria-hidden="true"></span>

                <div class="relative p-6 sm:p-9 rounded-[3px] bg-white border border-[#14163F]/10">

                    <p class="{{ $eyebrow }}">Sign in</p>
                    <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] leading-tight text-[#14163F]">
                        Welcome <span class="text-[#0B8DB5]">back</span>
                    </h1>
                    <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65">Sign in to manage your laundry orders and profile.</p>

                    {{-- Error box --}}
                    <div id="errorBox" role="alert" class="hidden mt-5 p-3.5 rounded-[3px] bg-red-50 border border-red-200 text-red-800">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                            <span id="errorMsg" class="text-sm font-semibold"></span>
                        </div>
                    </div>

                    {{-- Google (same-site URL so the login session stays on this domain) --}}
                    <button type="button" onclick="window.location.href = '/api/auth/google/redirect'" class="{{ $btnGhost }} w-full mt-6">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.13 0-5.78-2.11-6.73-4.96H1.18v3.15C3.15 21.32 7.23 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.27 14.24c-.25-.72-.38-1.49-.38-2.24s.13-1.52.38-2.24V6.61H1.18C.43 8.13 0 9.87 0 12s.43 3.87 1.18 5.39l4.09-3.15z"/>
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.23 0 3.15 2.68 1.18 6.61l4.09 3.15c.95-2.85 3.6-4.96 6.73-4.96z"/>
                        </svg>
                        Continue with Google
                    </button>

                    <div class="flex items-center gap-3 my-6" aria-hidden="true">
                        <span class="flex-1 h-px bg-[#14163F]/10"></span>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-[#14163F]/40">Or with phone</span>
                        <span class="flex-1 h-px bg-[#14163F]/10"></span>
                    </div>

                    <form id="loginForm" onsubmit="handleLogin(event)" class="space-y-4" novalidate>
                        <div>
                            <label for="phone" class="{{ $label }}">Phone number</label>
                            <input type="tel" id="phone" required inputmode="tel" autocomplete="tel" maxlength="20"
                                class="{{ $field }} tabular-nums" placeholder="e.g. 0712345678">
                        </div>

                        <div x-data="{ show: false }">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14163F]/60">Password</label>
                                <a href="/forgot-password" class="text-xs font-semibold text-[#0B8DB5] hover:text-[#14163F] transition-colors">Forgot password?</a>
                            </div>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="password" required autocomplete="current-password" maxlength="128"
                                    class="{{ $field }} pr-12" placeholder="Enter your password">
                                <button type="button" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show"
                                    class="absolute inset-y-0 right-0 w-12 flex items-center justify-center text-[#14163F]/45 hover:text-[#0B8DB5] transition-colors">
                                    <svg x-show="!show" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg x-show="show" x-cloak class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0112 19c-7 0-11-7-11-7a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 7 11 7a18.5 18.5 0 01-2.16 3.19M14.12 14.12a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                                </button>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn" class="{{ $btnPrimary }} w-full mt-2">
                            <svg id="btnSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span id="btnText">Sign in</span>
                        </button>
                    </form>

                    <p class="mt-7 text-center text-sm text-[#14163F]/65">
                        New to FreshMark?
                        <a href="/register" class="font-bold text-[#14163F] border-b-2 border-[#0B8DB5] pb-0.5 hover:text-[#0B8DB5] transition-colors">Create an account</a>
                    </p>
                </div>
            </div>

            <p class="mt-8 text-center"><a href="/" class="text-sm font-semibold text-[#14163F]/60 hover:text-[#0B8DB5] transition-colors">&larr; Back to homepage</a></p>
        </div>
    </main>
</div>

<script>
    const errorBox = document.getElementById('errorBox');
    const errorMsg = document.getElementById('errorMsg');

    function showError(message) {
        errorMsg.textContent = message;
        errorBox.classList.remove('hidden');
    }

    // Show a friendly message when we were redirected here with ?error=...
    (function showRedirectError() {
        const messages = {
            google_auth_failed: 'Google sign-in failed. Please try again.',
            google_email_unverified: 'Your Google email address is not verified, so we could not sign you in.',
            invalid_verification_link: 'That verification link is invalid or has expired.'
        };
        const code = new URLSearchParams(window.location.search).get('error');
        if (code && messages[code]) showError(messages[code]);
    })();

    async function handleLogin(e) {
        e.preventDefault();

        const phone = document.getElementById('phone').value.trim();
        // The password is sent exactly as typed (never trimmed), so it always matches what was registered
        const password = document.getElementById('password').value;

        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');

        errorBox.classList.add('hidden');

        if (!phone || !password) {
            showError('Please enter your phone number and password.');
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.textContent = 'Signing in...';

        try {
            const response = await fetch('/api/customer/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                credentials: 'same-origin', // lets the secure session cookie be saved
                body: JSON.stringify({ phone, password })
            });

            let data = {};
            try { data = await response.json(); } catch (_) { /* non-JSON response */ }

            if (!response.ok) {
                if (response.status === 419) {
                    throw new Error('Your page expired. Please refresh and try again.');
                }
                const firstFieldError = data.errors ? Object.values(data.errors).flat()[0] : null;
                throw new Error(firstFieldError || data.message || 'Login failed. Please check your credentials.');
            }

            // Login relies on the secure HttpOnly session cookie.
            // Remove any old bearer token left over from the previous token-based login.
            try {
                localStorage.removeItem('auth_token');
                localStorage.setItem('customer_data', JSON.stringify(data.customer));
            } catch (_) { /* storage unavailable */ }

            window.location.replace('/dashboard');

        } catch (err) {
            showError(err.message);

            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.textContent = 'Sign in';
        }
    }
</script>

</x-layouts.app>