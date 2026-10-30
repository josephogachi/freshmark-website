<x-layouts.app title="Create new password | FreshMark Dry Cleaners">

@php
    /* ---- Look and feel: same tokens as the homepage, login and register ---- */
    $eyebrow    = 'text-[11px] font-semibold uppercase tracking-[0.18em] text-[#0B7A9E]';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-12 px-7 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed';
    $field      = 'w-full h-12 px-4 rounded-[3px] bg-white border border-[#14163F]/15 text-sm font-medium text-[#14163F] placeholder:text-[#14163F]/35 outline-none transition focus:border-[#0EA5C6] focus:ring-2 focus:ring-[#0EA5C6]/25';
    $label      = 'block mb-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14163F]/60';
    $eyeOn      = '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>';
    $eyeOff     = '<path d="M17.94 17.94A10.07 10.07 0 0112 19c-7 0-11-7-11-7a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 7 11 7a18.5 18.5 0 01-2.16 3.19M14.12 14.12a3 3 0 11-4.24-4.24M1 1l22 22"/>';

    // [left %, size px, duration s, delay s, hide on phones (1/0)]
    $bubbles = [
        [8, 20, 15, 0, 0], [20, 46, 20, 3, 0], [34, 14, 12, 6, 1], [48, 34, 17, 1, 0],
        [60, 58, 23, 8, 1], [72, 18, 13, 4, 1], [84, 40, 19, 2, 0], [92, 16, 11, 7, 1],
    ];
    $bubblesLight = [[12, 22, 15, 0, 0], [40, 14, 12, 4, 1], [66, 40, 20, 2, 0], [90, 18, 13, 6, 0]];

    $tips = [
        ['Use at least 8 characters', 'Longer is stronger. A short phrase you will remember works well.'],
        ['Make it yours alone', 'Avoid your phone number, your name or a password you use elsewhere.'],
        ['Keep it private', 'We will never ask you for your password by phone or message.'],
    ];
@endphp

<x-slot name="head">
    <meta name="robots" content="noindex, nofollow">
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
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#9FDDF0]">Almost there</p>
            <h2 class="mt-4 font-extrabold tracking-[-0.03em] leading-[1.05]" style="font-size: clamp(2.2rem, 3.6vw, 3.4rem);">
                Choose a <span class="text-[#7DD3F0]">new password.</span>
            </h2>
            <p class="mt-4 text-base leading-relaxed text-white/65">Secure your account, then sign in and carry on.</p>

            <ul class="mt-9 space-y-5">
                @foreach ($tips as [$tt, $td])
                    <li class="flex gap-3.5">
                        <span class="shrink-0 w-8 h-8 rounded-[3px] bg-white/10 text-[#7DD3F0] flex items-center justify-center">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div>
                            <p class="text-[15px] font-bold tracking-tight">{{ $tt }}</p>
                            <p class="mt-0.5 text-sm leading-relaxed text-white/60">{{ $td }}</p>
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

                    <p class="{{ $eyebrow }}">Reset password</p>
                    <h1 class="mt-2 text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] leading-tight text-[#14163F]">
                        Create a <span class="text-[#0B8DB5]">new password</span>
                    </h1>
                    <p class="mt-2 text-[15px] leading-relaxed text-[#14163F]/65">Please secure your account with a strong password.</p>

                    @if (!$token || !$email)
                        {{-- Link is missing its token or email --}}
                        <div role="alert" class="mt-6 p-4 rounded-[3px] bg-red-50 border border-red-200 text-red-800">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                                <p class="text-sm font-semibold">Missing reset token or email. Please use the exact link sent to you.</p>
                            </div>
                        </div>
                        <a href="/forgot-password" class="{{ $btnPrimary }} w-full mt-6">Request a new link</a>
                    @else
                        {{-- Success box --}}
                        <div id="successBox" role="status" aria-live="polite" class="hidden mt-5 p-4 rounded-[3px] bg-[#E3F6EF] border border-[#B8EBDD] text-[#0F5F4A]">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                                <div>
                                    <p id="successMsg" class="text-sm font-semibold"></p>
                                    <p class="mt-1 text-xs font-medium">
                                        Redirecting to sign in... <a href="/login" class="font-bold underline underline-offset-2">Go now</a>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Error box --}}
                        <div id="errorBox" role="alert" class="hidden mt-5 p-3.5 rounded-[3px] bg-red-50 border border-red-200 text-red-800">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                                <span id="errorMsg" class="text-sm font-semibold"></span>
                            </div>
                        </div>

                        <form id="resetForm" onsubmit="handleResetPassword(event)" class="mt-6 space-y-4">
                            {{-- Hidden token --}}
                            <input type="hidden" id="token" value="{{ $token }}">

                            <div>
                                <label for="email" class="{{ $label }}">Email address</label>
                                <input type="email" id="email" value="{{ $email }}" readonly
                                    class="w-full h-12 px-4 rounded-[3px] bg-[#F4FBFD] border border-[#14163F]/10 text-sm font-medium text-[#14163F]/60 cursor-not-allowed outline-none">
                            </div>

                            <div x-data="{ show: false, pw: '', confirm: '' }" class="space-y-4">
                                <div>
                                    <label for="password" class="{{ $label }}">New password</label>
                                    <div class="relative">
                                        <input :type="show ? 'text' : 'password'" id="password" required minlength="8" autocomplete="new-password"
                                            x-model="pw" class="{{ $field }} pr-12" placeholder="Minimum 8 characters">
                                        <button type="button" @click="show = !show" :aria-label="show ? 'Hide passwords' : 'Show passwords'" :aria-pressed="show"
                                            class="absolute inset-y-0 right-0 w-12 flex items-center justify-center text-[#14163F]/45 hover:text-[#0B8DB5] transition-colors">
                                            <svg x-show="!show" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $eyeOn !!}</svg>
                                            <svg x-show="show" x-cloak class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $eyeOff !!}</svg>
                                        </button>
                                    </div>
                                    <div class="mt-2 flex items-center gap-3">
                                        <div class="flex-1 h-1 rounded-full bg-[#14163F]/10 overflow-hidden" aria-hidden="true">
                                            <span class="block h-full rounded-full transition-all duration-300"
                                                :class="pw.length >= 8 ? 'bg-[#0B8DB5]' : 'bg-[#F97316]'"
                                                :style="'width:' + Math.min(100, (pw.length / 8) * 100) + '%'"></span>
                                        </div>
                                        <p class="text-xs font-medium" :class="pw.length >= 8 ? 'text-[#0B7A9E]' : 'text-[#14163F]/50'"
                                            x-text="pw.length >= 8 ? 'Looks good' : 'At least 8 characters'">At least 8 characters</p>
                                    </div>
                                </div>

                                <div>
                                    <label for="password_confirmation" class="{{ $label }}">Confirm new password</label>
                                    <input :type="show ? 'text' : 'password'" id="password_confirmation" required minlength="8" autocomplete="new-password"
                                        x-model="confirm" class="{{ $field }}" placeholder="Re-enter your password"
                                        :class="confirm.length && confirm !== pw ? '!border-red-400' : ''">
                                    <p x-show="confirm.length && confirm !== pw" x-cloak class="mt-1.5 text-xs font-medium text-red-600">Passwords do not match yet.</p>
                                    <p x-show="confirm.length && confirm === pw" x-cloak class="mt-1.5 text-xs font-medium text-[#0B7A9E]">Passwords match.</p>
                                </div>
                            </div>

                            <button type="submit" id="submitBtn" class="{{ $btnPrimary }} w-full mt-2">
                                <svg id="btnSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span id="btnText">Reset password</span>
                            </button>
                        </form>

                        <p class="mt-7 text-center text-sm text-[#14163F]/65">
                            Changed your mind?
                            <a href="/login" class="font-bold text-[#14163F] border-b-2 border-[#0B8DB5] pb-0.5 hover:text-[#0B8DB5] transition-colors">Back to sign in</a>
                        </p>
                    @endif
                </div>
            </div>

            <p class="mt-8 text-center"><a href="/" class="text-sm font-semibold text-[#14163F]/60 hover:text-[#0B8DB5] transition-colors">&larr; Back to homepage</a></p>
        </div>
    </main>
</div>

@if ($token && $email)
<script>
    async function handleResetPassword(e) {
        e.preventDefault();

        const token = document.getElementById('token').value;
        const email = document.getElementById('email').value;
        // Passwords are sent exactly as typed (never trimmed)
        const password = document.getElementById('password').value;
        const passwordConfirmation = document.getElementById('password_confirmation').value;

        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');

        const successBox = document.getElementById('successBox');
        const successMsg = document.getElementById('successMsg');
        const errorBox = document.getElementById('errorBox');
        const errorMsg = document.getElementById('errorMsg');
        const resetForm = document.getElementById('resetForm');

        // Reset UI states
        successBox.classList.add('hidden');
        errorBox.classList.add('hidden');

        if (password !== passwordConfirmation) {
            errorMsg.innerText = "Passwords don't match.";
            errorBox.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.innerText = 'Resetting...';

        try {
            const response = await fetch('/api/customer/reset-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    token,
                    email,
                    password,
                    password_confirmation: passwordConfirmation
                })
            });

            let data = {};
            try { data = await response.json(); } catch (_) { /* non-JSON response */ }

            if (!response.ok) {
                const firstFieldError = data.errors ? Object.values(data.errors).flat()[0] : null;
                throw new Error(firstFieldError || data.message || 'Invalid or expired token. Please request a new link.');
            }

            // Show success, hide form
            successMsg.innerText = data.message || 'Password has been reset successfully!';
            successBox.classList.remove('hidden');
            resetForm.classList.add('hidden');

            // Redirect to login
            setTimeout(() => {
                window.location.href = '/login';
            }, 3000);

        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');

            // Re-enable form
            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.innerText = 'Reset password';
        }
    }
</script>
@endif

</x-layouts.app>