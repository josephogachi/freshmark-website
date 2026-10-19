<x-layouts.app title="Verify Email | Freshmark">

<div class="min-h-screen flex items-center justify-center bg-slate-50 dark:bg-slate-900 font-sans p-6 relative overflow-hidden">
    <!-- Abstract Background Blobs -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/10 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-[#ffd500]/10 rounded-full blur-[100px] pointer-events-none"></div>

    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-8 sm:p-10 rounded-3xl shadow-[0_10px_40px_rgb(0,0,0,0.08)] dark:shadow-none border border-slate-100 dark:border-slate-700 relative z-10">
        
        <div class="text-center mb-8">
            <a href="/" class="inline-block text-2xl font-black text-[#1a1c4b] dark:text-white tracking-tight mb-2">
                Fresh Mark <span class="text-amber-500">Dry Cleaners</span>
            </a>
            <h2 class="text-2xl font-black text-[#1a1c4b] dark:text-white">Verify Your Email</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1.5 text-sm">
                We sent a secure verification link to <br/>
                <span id="userEmail" class="font-bold text-slate-800 dark:text-white">...</span>
            </p>
        </div>

        @if($error === 'invalid')
            <div class="mb-6 bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm font-bold border border-red-100 dark:border-red-500/20 text-center">
                The verification link was invalid or has expired. Please request a new one.
            </div>
        @endif

        <!-- Success Alert Box -->
        <div id="successBox" class="hidden mb-6 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 p-4 rounded-xl text-sm font-bold border border-emerald-100 dark:border-emerald-500/20 text-center">
            <span id="successMsg"></span>
        </div>

        <!-- Error Alert Box -->
        <div id="errorBox" class="hidden mb-6 bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm font-bold border border-red-100 dark:border-red-500/20 text-center">
            <span id="errorMsg"></span>
        </div>

        <div class="bg-slate-50 dark:bg-slate-900/50 rounded-2xl p-6 border border-slate-100 dark:border-slate-700 mb-6 text-center">
            <div class="w-16 h-16 bg-indigo-100 dark:bg-slate-700 text-[#1a1c4b] dark:text-indigo-400 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-400 font-medium">
                Click the link in the email to activate your account and access your dashboard.
            </p>
        </div>

        <button
            id="resendBtn"
            onclick="handleResend()"
            class="w-full bg-[#1a1c4b] hover:bg-indigo-900 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-black py-4 rounded-2xl transition-all shadow-lg shadow-indigo-900/20 dark:shadow-none disabled:bg-slate-300 disabled:dark:bg-slate-700 disabled:shadow-none text-sm tracking-wide"
        >
            <span id="btnText">RESEND VERIFICATION LINK</span>
        </button>

        <div class="mt-6 text-center">
            <button 
                onclick="handleSignOut()" 
                class="text-sm font-bold text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 transition-colors"
            >
                Sign out and use a different account
            </button>
        </div>
        
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Get customer data
        const data = localStorage.getItem('customer_data');
        if (!data) {
            window.location.href = '/login';
            return;
        }
        
        const customer = JSON.parse(data);
        
        // Populate email in UI
        if (customer.email) {
            document.getElementById('userEmail').innerText = customer.email;
        }

        // 2. If already verified, or if they didn't provide an email, let them into the dashboard
        if (customer.email_verified_at || !customer.email) {
            window.location.href = '/dashboard';
        }
    });

    async function handleResend() {
        const btn = document.getElementById('resendBtn');
        const btnText = document.getElementById('btnText');
        const successBox = document.getElementById('successBox');
        const successMsg = document.getElementById('successMsg');
        const errorBox = document.getElementById('errorBox');
        const errorMsg = document.getElementById('errorMsg');

        // Reset UI states
        errorBox.classList.add('hidden');
        successBox.classList.add('hidden');
        btn.disabled = true;
        btnText.innerText = 'SENDING...';

        try {
            const response = await fetch('/api/customer/email/resend', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Failed to send link. Please try again in a minute.');
            }

            // Show success
            successMsg.innerText = 'Verification link sent! Please check your inbox and spam folder.';
            successBox.classList.remove('hidden');
            
        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');
            
            // Re-enable button so they can try again if it fails
            btn.disabled = false;
        } finally {
            // If successful, leave the button disabled to prevent spamming
            if (successBox.classList.contains('hidden')) {
                btnText.innerText = 'RESEND VERIFICATION LINK';
            } else {
                btnText.innerText = 'LINK SENT';
            }
        }
    }

    function handleSignOut() {
        // Clear local storage and redirect to login
        localStorage.removeItem('auth_token');
        localStorage.removeItem('customer_data');
        window.location.href = '/login';
        
        // Note: You may also want to call your Laravel logout endpoint here if using Sanctum/web guard
        // fetch('/logout', { method: 'POST', ... });
    }
</script>

</x-layouts.app>