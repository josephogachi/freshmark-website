<div id="cookieConsentBanner" class="hidden fixed bottom-6 left-6 right-6 sm:left-auto sm:right-6 sm:max-w-md z-[9999] bg-[#1a1c4b] text-white p-6 rounded-3xl shadow-2xl border border-indigo-900/50 flex-col gap-4 animate-in fade-in slide-in-from-bottom duration-300">
    <div class="flex items-start gap-4">
        <div class="w-10 h-10 rounded-2xl bg-orange-500 text-white flex items-center justify-center font-black shrink-0">
            🍪
        </div>
        <div>
            <h4 class="font-black text-base text-white">We value your privacy</h4>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                We use cookies to personalize content, analyze traffic, and ensure you get the best experience on our platform. Read our 
                <a href="/privacy-policy" class="text-orange-400 hover:text-orange-300 underline font-bold transition-colors">
                    Privacy Policy
                </a>.
            </p>
        </div>
    </div>
    <div class="flex items-center justify-end gap-3 pt-2">
        <button 
            onclick="handleAcceptCookies()"
            class="w-full bg-orange-500 hover:bg-orange-400 text-white font-black text-xs py-3 px-5 rounded-xl transition-all shadow-md hover:-translate-y-0.5"
        >
            Accept All Cookies
        </button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Check if the user has already accepted cookies
        if (!localStorage.getItem('cookie_consent_accepted')) {
            const banner = document.getElementById('cookieConsentBanner');
            // Remove 'hidden' and add Tailwind's 'flex' class to display it
            banner.classList.remove('hidden');
            banner.classList.add('flex');
        }
    });

    function handleAcceptCookies() {
        // Save consent to local storage
        localStorage.setItem('cookie_consent_accepted', 'true');
        
        // Hide the banner
        const banner = document.getElementById('cookieConsentBanner');
        banner.classList.remove('flex');
        banner.classList.add('hidden');
    }
</script>