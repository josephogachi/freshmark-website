<x-layouts.app title="Forgot Password | Freshmark">

<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden py-16 md:py-24 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 relative z-10">
        
        <div class="text-center mb-6">
            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white tracking-tight">Forgot Password?</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs font-medium">Enter your phone number and we will send you instructions to reset it.</p>
        </div>

        <!-- Success Alert Box -->
        <div id="successBox" class="hidden bg-emerald-50 border border-emerald-200 text-emerald-700 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400 p-3 rounded-sm mb-5 text-xs font-medium flex items-start gap-2">
            <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="successMsg"></span>
        </div>

        <!-- Error Alert Box -->
        <div id="errorBox" class="hidden bg-red-50 border border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 p-3 rounded-sm mb-5 text-xs font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="errorMsg"></span>
        </div>

        <form id="forgotPasswordForm" onsubmit="handleForgot(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Phone Number</label>
                <input
                    type="text"
                    id="phone"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all dark:text-white tabular-nums"
                    placeholder="e.g. 0712345678"
                />
            </div>

            <button
                type="submit"
                id="submitBtn"
                class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm transition-colors shadow-sm disabled:opacity-50 mt-2 text-xs flex items-center justify-center gap-2"
            >
                <svg id="btnSpinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="btnText">Send Reset Instructions</span>
            </button>
        </form>

        <p class="text-center mt-6 text-xs text-slate-500 dark:text-slate-400">
            Remember your password? 
            <a href="/login" class="text-slate-900 dark:text-white font-semibold hover:underline">
                Back to Login
            </a>
        </p>
    </div>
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

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Failed to send reset request.');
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
            btnText.innerText = 'Send Reset Instructions';
        }
    }
</script>

</x-layouts.app>