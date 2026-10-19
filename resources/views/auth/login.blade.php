<x-layouts.app title="Login | Freshmark">

<div class="flex-1 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden py-16 md:py-24 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 relative z-10">
        
        <div class="text-center mb-6">
            <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white tracking-tight">Welcome Back</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1 text-xs font-medium">Sign in to manage your laundry orders and profile</p>
        </div>

        <!-- Error Alert Box -->
        <div id="errorBox" class="hidden bg-red-50 border border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 p-3 rounded-sm mb-5 text-xs font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="errorMsg"></span>
        </div>

        <!-- Google OAuth Button -->
        <button
            type="button"
            onclick="window.location.href = 'https://api.freshmarkdrycleaners.co.ke/api/auth/google/redirect'"
            class="w-full flex items-center justify-center gap-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium py-2.5 px-4 rounded-sm border border-slate-200 dark:border-slate-600 transition-colors shadow-sm mb-5 text-xs"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.13 0-5.78-2.11-6.73-4.96H1.18v3.15C3.15 21.32 7.23 24 12 24z"/>
                <path fill="#FBBC05" d="M5.27 14.24c-.25-.72-.38-1.49-.38-2.24s.13-1.52.38-2.24V6.61H1.18C.43 8.13 0 9.87 0 12s.43 3.87 1.18 5.39l4.09-3.15z"/>
                <path fill="#EA4335" d="M12 4.75c1.76 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.23 0 3.15 2.68 1.18 6.61l4.09 3.15c.95-2.85 3.6-4.96 6.73-4.96z"/>
            </svg>
            <span>Continue with Google</span>
        </button>

        <div class="flex items-center my-5">
            <div class="flex-1 border-t border-slate-200 dark:border-slate-700"></div>
            <span class="px-3 text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Or with phone</span>
            <div class="flex-1 border-t border-slate-200 dark:border-slate-700"></div>
        </div>

        <form id="loginForm" onsubmit="handleLogin(event)" class="space-y-4">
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

            <div>
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Password</label>
                    <a href="/forgot-password" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        Forgot Password?
                    </a>
                </div>
                <input
                    type="password"
                    id="password"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all dark:text-white"
                    placeholder="••••••••"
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
                <span id="btnText">Sign In</span>
            </button>
        </form>

        <p class="text-center mt-6 text-xs text-slate-500 dark:text-slate-400">
            Don't have an account? 
            <a href="/register" class="text-slate-900 dark:text-white font-semibold hover:underline">
                Register here
            </a>
        </p>
    </div>
</div>

<script>
    async function handleLogin(e) {
        e.preventDefault();
        
        const phone = document.getElementById('phone').value;
        const password = document.getElementById('password').value;
        
        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const errorBox = document.getElementById('errorBox');
        const errorMsg = document.getElementById('errorMsg');

        // Reset state
        errorBox.classList.add('hidden');
        btn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.innerText = 'Signing In...';

        try {
            const response = await fetch('/api/customer/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ phone, password })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Login failed. Please check your credentials.');
            }

            // Mimicking the exact behavior from the original Next.js implementation
            localStorage.setItem('auth_token', data.access_token);
            localStorage.setItem('customer_data', JSON.stringify(data.customer));

            window.location.href = '/dashboard';
            
        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');
            
            // Re-enable button on failure
            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.innerText = 'Sign In';
        }
    }
</script>

</x-layouts.app>