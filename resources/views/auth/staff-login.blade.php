<x-layouts.app title="Staff Login | Freshmark">

<div class="min-h-screen bg-[#F4F5F7] dark:bg-slate-900 flex items-center justify-center font-sans p-4">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 p-6 sm:p-8 relative z-10">
        
        <div class="text-center mb-6">
            <h1 class="text-xl sm:text-2xl font-bold text-[#1A1C4B] dark:text-white tracking-tight mb-1">
                FreshMark<span class="text-[#f97316]">.</span> Staff
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs font-medium">Sign in to manage operations, services, and orders.</p>
        </div>

        <!-- Error Alert Box -->
        <div id="errorBox" class="hidden mb-5 bg-red-50 border border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 p-3 rounded-sm text-xs font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span id="errorMsg"></span>
        </div>

        <form id="staffLoginForm" onsubmit="handleStaffLogin(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                <input
                    type="email"
                    id="email"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] transition-all text-slate-900 dark:text-white"
                    placeholder="staff@freshmarkdrycleaners.co.ke"
                />
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Password</label>
                    <a href="/staff/forgot-password" class="text-xs font-semibold text-[#f97316] hover:underline">
                        Forgot Password?
                    </a>
                </div>
                <input
                    type="password"
                    id="password"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] transition-all text-slate-900 dark:text-white"
                    placeholder="••••••••"
                />
            </div>

            <button
                type="submit"
                id="submitBtn"
                class="w-full bg-[#1A1C4B] hover:bg-[#25286a] dark:bg-[#f97316] dark:hover:bg-[#ea580c] text-white font-medium py-2.5 rounded-sm transition-colors shadow-sm disabled:opacity-50 mt-2 text-xs uppercase tracking-wider flex items-center justify-center gap-2"
            >
                <svg id="btnSpinner" class="hidden animate-spin w-4 h-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="btnText">Sign In</span>
            </button>
        </form>
        
    </div>
</div>

<script>
    async function handleStaffLogin(e) {
        e.preventDefault();
        
        const email = document.getElementById('email').value.trim();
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
        btnText.innerText = 'Signing in...';

        try {
            const response = await fetch('/api/staff/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ email, password })
            });

            const data = await response.json();

            if (!response.ok) {
                let errorMessage = 'Invalid credentials. Please try again.';
                
                if (data.errors && data.errors.email) {
                    errorMessage = data.errors.email[0];
                } else if (data.message) {
                    errorMessage = data.message;
                }
                
                throw new Error(errorMessage);
            }

            const token = data.token || data.access_token;
            const user = data.user;

            if (token) {
                localStorage.setItem('auth_token', token);
                if (user) {
                    localStorage.setItem('admin_user', JSON.stringify(user));
                }
                window.location.href = '/admin/services';
            } else {
                throw new Error('Authentication failed: No token received from server.');
            }
            
        } catch (err) {
            errorMsg.innerText = err.message;
            errorBox.classList.remove('hidden');
            errorBox.classList.add('flex');
            
            // Re-enable button on failure
            btn.disabled = false;
            spinner.classList.add('hidden');
            btnText.innerText = 'Sign In';
        }
    }
</script>

</x-layouts.app>