<x-layouts.app title="Forgot password | FreshMark Dry Cleaners">

@php
    /* ---- Look and feel: same tokens as the homepage, login and register ---- */
    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full h-12 px-4 rounded-[3px] bg-white border border-[#14163F]/15 text-sm font-medium text-[#14163F] placeholder:text-[#14163F]/35 outline-none transition focus:border-[#0EA5C6] focus:ring-2 focus:ring-[#0EA5C6]/25';
    $label      = 'block mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14163F]/60';

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $bubbles = [
        [8, 20, 15, 0, 0], [20, 46, 20, 3, 0], [34, 14, 12, 6, 1], [48, 34, 17, 1, 0],
        [60, 58, 23, 8, 1], [72, 18, 13, 4, 1], [84, 40, 19, 2, 0], [92, 16, 11, 7, 1],
    ];
    $bubblesLight = [[12, 22, 15, 0, 0], [40, 14, 12, 4, 1], [66, 40, 20, 2, 0], [90, 18, 13, 6, 0]];

    $steps = [
        ['Enter your phone number', 'Use the number you registered with.'],
        ['Check your phone', 'We send you instructions to reset your password.'],
        ['Choose a new password', 'Then sign in and carry on with your orders.'],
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

    .fm-rise { animation: fmIn .7s ease both; }
    @keyframes fmIn { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-rise { animation: none !important; }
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
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#9FDDF0]">Account help</p>
            <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.05]" style="font-size: clamp(2.2rem, 3.6vw, 3.4rem);">
                Locked out? <span class="text-[#7DD3F0]">No problem.</span>
            </h2>
            <p class="mt-4 text-base leading-relaxed text-white/65">Three quick steps and you are back to tracking your laundry.</p>

            <ol class="mt-9 space-y-5">
                @foreach ($steps as $i => [$st, $sd])
                    <li class="flex gap-3.5">
                        <span class="shrink-0 w-8 h-8 rounded-[3px] bg-white/10 text-[#7DD3F0] flex items-center justify-center text-sm font-extrabold tabular-nums">{{ $i + 1 }}</span>
                        <div>
                            <p class="text-[15px] font-bold tracking-tight">{{ $st }}</p>
                            <p class="mt-0.5 text-sm leading-relaxed text-white/60">{{ $sd }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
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

                    <p class="{{ $eyebrow }}">Reset password</p>
                    <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] leading-tight text-[#14163F]">
                        Forgot your <span class="text-[#0B8DB5]">password?</span>
                    </h1>
                    <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65">Enter your phone number and we will send you instructions to reset it.</p>

                    {{-- Success box --}}
                    <div id="successBox" role="status" aria-live="polite" class="hidden mt-5 p-3.5 rounded-[3px] bg-[#E3F6EF] border border-[#B8EBDD] text-[#0F5F4A]">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                            <span id="successMsg" class="text-sm font-semibold"></span>
                        </div>
                    </div>

                    {{-- Error box --}}
                    <div id="errorBox" role="alert" class="hidden mt-5 p-3.5 rounded-[3px] bg-red-50 border border-red-200 text-red-800">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                            <span id="errorMsg" class="text-sm font-semibold"></span>
                        </div>
                    </div>

                    <form id="forgotPasswordForm" onsubmit="handleForgot(event)" class="mt-6 space-y-4" novalidate>
                        <div>
                            <label for="phone" class="{{ $label }}">Phone number</label>
                            <input type="tel" id="phone" required inputmode="tel" autocomplete="tel" maxlength="20"
                                class="{{ $field }} tabular-nums" placeholder="e.g. 0712345678">
                        </div>

                        <button type="submit" id="submitBtn" class="{{ $btnPrimary }} w-full mt-2">
                            <svg id="btnSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span id="btnText">Send reset instructions</span>
                        </button>
                    </form>

                    <p class="mt-7 text-center text-sm text-[#14163F]/65">
                        Remember your password?
                        <a href="/login" class="font-bold text-[#14163F] border-b-2 border-[#0B8DB5] pb-0.5 hover:text-[#0B8DB5] transition-colors">Back to sign in</a>
                    </p>
                </div>
            </div>

            <p class="mt-8 text-center"><a href="/" class="text-sm font-semibold text-[#14163F]/60 hover:text-[#0B8DB5] transition-colors">&larr; Back to homepage</a></p>
        </div>
    </main>
</div>

<script>
    async function handleForgot(e) {
        e.preventDefault();

        const phone = document.getElementById('phone').value.trim();
        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const errorBox = document.getElementById('errorBox');
        const errorMsg = document.getElementById('errorMsg');
        const successBox = document.getElementById('successBox');
        const successMsg = document.getElementById('successMsg');

        errorBox.classList.add('hidden');
        successBox.classList.add('hidden');

        if (!phone) {
            errorMsg.innerText = 'Please enter your phone number.';
            errorBox.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.innerText = 'Sending...';

        try {
            const response = await fetch('/customer/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ phone })
            });

            let data = {};
            try { data = await response.json(); } catch (_) { /* non-JSON response */ }

            if (!response.ok) {
                const firstFieldError = data.errors ? Object.values(data.errors).flat()[0] : null;
                throw new Error(firstFieldError || data.message || 'Failed to send reset request.');
            }

            successMsg.innerText = data.message || 'Reset instructions sent! Check your phone.';
            successBox.classList.remove('hidden');
            document.getElementById('forgotPasswordForm').reset();

        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.innerText = 'Send reset instructions';
        }
    }
</script>

</x-layouts.app>