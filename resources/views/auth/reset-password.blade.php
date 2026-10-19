<x-layouts.app title="Reset Password | Freshmark">

<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden py-16 md:py-24 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">
    
    <!-- Background Blobs -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/10 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-[#ffd500]/10 rounded-full blur-[100px] pointer-events-none"></div>

    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-8 sm:p-10 rounded-[2rem] shadow-[0_10px_40px_rgb(0,0,0,0.06)] dark:shadow-none border border-slate-100 dark:border-slate-700 relative z-10">
        
        <div class="text-center mb-8">
            <h2 class="text-2xl font-black text-[#1a1c4b] dark:text-white tracking-tight">Create New Password</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1.5 text-sm font-medium">Please secure your account with a strong password.</p>
        </div>

        @if(!$token || !$email)
            <div class="text-center py-4">
                <div class="bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm font-bold border border-red-100 dark:border-red-500/20 mb-6">
                    Missing reset token or email. Please use the exact link sent to your email.
                </div>
                <a href="/forgot-password" class="text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors">
                    Request a new link
                </a>
            </div>
        @else
            <!-- Success Message -->
            <div id="successBox" class="hidden mb-6 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 p-4 rounded-xl text-sm font-bold border border-emerald-100 dark:border-emerald-500/20 text-center">
                <span id="successMsg"></span>
                <p class="mt-2 text-xs font-medium">Redirecting to login...</p>
            </div>

            <!-- Error Message -->
            <div id="errorBox" class="hidden mb-6 bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 p-4 rounded-xl text-sm font-bold border border-red-100 dark:border-red-500/20 text-center">
                <span id="errorMsg"></span>
            </div>

            <form id="resetForm" onsubmit="handleResetPassword(event)" class="space-y-4">
                <!-- Hidden inputs for token and email -->
                <input type="hidden" id="token" value="{{ $token }}">
                
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        value="{{ $email }}"
                        readonly
                        disabled
                        class="w-full bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl px-4 py-3.5 text-sm text-slate-500 font-medium cursor-not-allowed"
                    />
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">New Password</label>
                    <input
                        type="password"
                        id="password"
                        required
                        minlength="8"
                        class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-600 rounded-2xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-[#1a1c4b] dark:focus:ring-indigo-500 focus:bg-white dark:focus:bg-slate-900 outline-none transition-all font-bold text-slate-700 dark:text-white placeholder:text-slate-400"
                        placeholder="••••••••"
                    />
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Confirm New Password</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        required
                        minlength="8"
                        class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-600 rounded-2xl px-4 py-3.5 text-sm focus:ring-2 focus:ring-[#1a1c4b] dark:focus:ring-indigo-500 focus:bg-white dark:focus:bg-slate-900 outline-none transition-all font-bold text-slate-700 dark:text-white placeholder:text-slate-400"
                        placeholder="••••••••"
                    />
                </div>

                <button
                    type="submit"
                    id="submitBtn"
                    class="w-full bg-[#1a1c4b] hover:bg-indigo-900 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-black py-4 rounded-2xl transition-all shadow-[0_8px_20px_rgba(26,28,75,0.2)] dark:shadow-none disabled:bg-slate-300 disabled:dark:bg-slate-700 disabled:shadow-none mt-2 text-sm tracking-wide"
                >
                    <span id="btnText">RESET PASSWORD</span>
                </button>
            </form>
        @endif

    </div>
</div>

<script>
    async function handleResetPassword(e) {
        e.preventDefault();
        
        const token = document.getElementById('token').value;
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const passwordConfirmation = document.getElementById('password_confirmation').value;
        
        const btn = document.getElementById('submitBtn');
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
        btnText.innerText = 'RESETTING...';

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

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Invalid or expired token. Please request a new link.');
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
            btnText.innerText = 'RESET PASSWORD';
        }
    }
</script>

</x-layouts.app>