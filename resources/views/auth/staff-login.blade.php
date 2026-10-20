<x-layouts.app title="Staff Login | Freshmark">

<div class="min-h-screen bg-[#F4F5F7] dark:bg-slate-900 flex items-center justify-center font-sans p-4">
    <div class="max-w-md w-full bg-white dark:bg-slate-800 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 p-6 sm:p-8 relative z-10">
        
        <div class="text-center mb-6">
            <h1 class="text-xl sm:text-2xl font-bold text-[#1A1C4B] dark:text-white tracking-tight mb-1">
                FreshMark<span class="text-[#f97316]">.</span> Staff
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs font-medium">Sign in to manage operations, services, and orders.</p>
        </div>

        <!-- Laravel Session Error Alert Box -->
        @if ($errors->any())
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 p-3 rounded-sm text-xs font-medium flex items-start gap-2">
                <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div class="flex flex-col gap-1">
                    @foreach ($errors->all() as $error)
                        <span>{{ $error }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Standard Web Form Submission (Method POST) -->
        <form method="POST" action="{{ url('/staff/login') }}" class="space-y-4">
            @csrf
            
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] transition-all text-slate-900 dark:text-white"
                    placeholder="staff@freshmarkdrycleaners.co.ke"
                />
            </div>

            <div>
                <div class="flex justify-between items-center mb-2">
                    <label for="password" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Password</label>
                    <a href="{{ url('/staff/forgot-password') }}" class="text-xs font-semibold text-[#f97316] hover:underline">
                        Forgot Password?
                    </a>
                </div>
                <input
                    type="password"
                    name="password"
                    id="password"
                    required
                    class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] transition-all text-slate-900 dark:text-white"
                    placeholder="••••••••"
                />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center mt-2">
                <input type="checkbox" name="remember" id="remember" class="w-4 h-4 rounded-sm border-slate-300 dark:border-slate-600 text-[#f97316] focus:ring-[#f97316] cursor-pointer">
                <label for="remember" class="ml-2 block text-xs font-medium text-slate-500 dark:text-slate-400 cursor-pointer">Keep me signed in</label>
            </div>

            <button
                type="submit"
                class="w-full bg-[#1A1C4B] hover:bg-[#25286a] dark:bg-[#f97316] dark:hover:bg-[#ea580c] text-white font-medium py-2.5 rounded-sm transition-colors shadow-sm mt-4 text-xs uppercase tracking-wider flex items-center justify-center gap-2"
            >
                <span>Sign In</span>
            </button>
        </form>
        
    </div>
</div>

</x-layouts.app>