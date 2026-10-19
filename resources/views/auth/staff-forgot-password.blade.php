<x-layouts.app title="Staff Forgot Password | Freshmark">

<div class="min-h-screen bg-[#F4F5F7] dark:bg-slate-900 flex items-center justify-center p-4 sm:p-6 font-sans">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 relative z-10">
        
        <div class="text-center mb-6">
            <div class="w-10 h-10 bg-[#1A1C4B]/5 dark:bg-slate-700 text-[#1A1C4B] dark:text-[#f97316] rounded-sm flex items-center justify-center mx-auto mb-3 border border-[#1A1C4B]/10">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white tracking-tight">Staff Password Recovery</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs font-medium">Enter your registered email address to receive reset instructions.</p>
        </div>

        <!-- Error Alert Box -->
        <div id="errorBox" class="hidden bg-red-50 border border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 p-3 rounded-sm mb-5 text-xs font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="errorMsg"></span>
        </div>

        <!-- Success Alert Box -->
        <div id="successBox" class="hidden bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-300 p-3 rounded-sm mb-5 text-xs font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="successMsg"></span>
        </div>

        <form id="forgotPasswordForm" onsubmit="handleForgotPassword(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Work Email Address</label>
                <input
                    type="email"
                    id="email"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all text-slate-900 dark:text-white"
                    placeholder="staff@freshmarkdrycleaners.co.ke"
                />
            </div>

            <button
                type="submit"
                id="submitBtn"
                class="w-full bg-[#1A1C4B] hover:bg-[#25286a] dark:bg-[#f97316] dark:hover:bg-[#ea580c] text-white font-medium py-2.5 rounded-sm transition-colors shadow-sm disabled:opacity-50 text-xs flex items-center justify-center gap-2 tracking-wide uppercase"
            >
                <svg id="btnSpinner" class="hidden animate-spin w-4 h-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="btnText">Send Reset Link</span>
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700 text-center">
            <a href="/staff/login" class="text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-[#1A1C4B] dark:hover:text-white inline-flex items-center gap-1.5 transition-colors">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <line x1="19" y1="12" x2="5" y2="12" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="12 19 5 12 12 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span>Return to Staff Login</span>
            </a>
        </div>

    </div>
</div>

<script>
    async function handleForgotPassword(e) {
        e.preventDefault();
        
        const email = document.getElementById('email').value.trim();
        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        
        const errorBox = document.getElementById('errorBox');
        const errorMsg = document.getElementById('errorMsg');
        const successBox = document.getElementById('successBox');
        const successMsg = document.getElementById('successMsg');

        // Reset UI states
        errorBox.classList.add('hidden');
        successBox.classList.add('hidden');
        btn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.innerText = 'Sending Instructions...';

        try {
            const response = await fetch('/api/admin/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ email })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Failed to process request. Please check the email address.');
            }

            // Show success
            successMsg.innerText = data.message || 'Password reset instructions have been sent to your email.';
            successBox.classList.remove('hidden');
            successBox.classList.add('flex');
            
            // Clear input
            document.getElementById('email').value = '';
            
        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');
            errorBox.classList.add('flex');
        } finally {
            // Always re-enable button
            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.innerText = 'Send Reset Link';
        }
    }
</script>

</x-layouts.app>