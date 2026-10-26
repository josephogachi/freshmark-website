@props(['title' => 'FreshMark Dry Cleaners', 'description' => null])

@php
    /*
     |--------------------------------------------------------------------------
     | Site settings (CMS), read on the server so the header, footer and links are
     | in the page HTML from the first byte (better for SEO, no flicker).
     | Works whether `settings` is a key/value table (key, value) or a single row.
     |--------------------------------------------------------------------------
     */
    $cfgData = [];
    try {
        $cfgData = \Illuminate\Support\Facades\DB::table('settings')->pluck('value', 'key')->all();
    } catch (\Throwable $e) {
        try {
            $row = \Illuminate\Support\Facades\DB::table('settings')->first();
            $cfgData = $row ? (array) $row : [];
        } catch (\Throwable $e2) {
            $cfgData = [];
        }
    }
    $cfg = fn (string $key, $default = null) => (isset($cfgData[$key]) && $cfgData[$key] !== '') ? $cfgData[$key] : $default;

    $resolveUrl = function ($path) {
        if (! $path) return null;
        if (preg_match('#^(https?:)?//#', $path)) return $path;
        if (str_starts_with($path, '/')) return url($path);
        return asset('storage/' . ltrim($path, '/'));
    };

    $brandName   = (string) $cfg('company_name', $cfg('business_name', 'FreshMark'));
    $logoUrl     = $resolveUrl($cfg('logo_url'));
    $phone       = (string) $cfg('contact_phone', '0729 998 509');
    $phoneDigits = preg_replace('/\D/', '', $phone);
    $phoneTel    = str_starts_with($phoneDigits, '0') ? '+254' . substr($phoneDigits, 1) : '+' . $phoneDigits;
    $email       = (string) $cfg('contact_email', $cfg('support_email', 'info@freshmarkdrycleaners.co.ke'));
    $address     = (string) $cfg('contact_address', 'Kitengela, Kenya');

    $waDigits = preg_replace('/\D/', '', (string) $cfg('whatsapp_number', $phone));
    if (str_starts_with($waDigits, '0')) $waDigits = '254' . substr($waDigits, 1);
    $waLink = $waDigits ? 'https://wa.me/' . $waDigits : null;

    $isCustomer = false;
    try { $isCustomer = auth('customer')->check(); } catch (\Throwable $e) { $isCustomer = false; }

    $home = url('/');
    $navLinks = [
        ['name' => 'Home',         'href' => $home,                 'active' => request()->is('/')],
        ['name' => 'Services',     'href' => url('/services'),      'active' => request()->is('services') || request()->is('service')],
        ['name' => 'How it works', 'href' => $home . '#how',        'active' => false],
        ['name' => 'About',        'href' => url('/about'),         'active' => request()->is('about')],
        ['name' => 'Contact',      'href' => url('/contact'),       'active' => request()->is('contact')],
    ];

    $footerServices = [];
    try {
        $footerServices = \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->limit(6)->get(['id', 'name'])->all();
    } catch (\Throwable $e) {
        $footerServices = [];
    }

    $socialIcons = [
        'facebook'  => ['Facebook',  '<path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>'],
        'instagram' => ['Instagram', '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><path d="M17.5 6.5h.01"/>'],
        'tiktok'    => ['TikTok',    '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>'],
        'twitter'   => ['X',         '<path d="M4 4l16 16M20 4L4 20"/>'],
    ];
    $socials = [];
    foreach ($socialIcons as $key => [$label, $svg]) {
        $url = $cfg($key . '_url');
        if ($url) $socials[] = ['label' => $label, 'url' => $url, 'svg' => $svg];
    }

    // Default SEO tags (used only when a page does not provide its own through the "head" slot)
    $hasHeadSlot = isset($head) && trim((string) $head) !== '';
    $metaDescription = $description ?: 'FreshMark Dry Cleaners offers laundry, dry cleaning and ironing in Kitengela, with pickup and delivery to your door.';

    $ctaClass = 'inline-flex items-center justify-center bg-[#f97316] hover:bg-[#ea580c] text-white text-[13px] font-bold px-5 py-2.5 rounded-lg transition-colors';
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    @if ($hasHeadSlot)
        {{ $head }}
    @else
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url()->current() }}">
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN (or your compiled app.css) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; scroll-padding-top: 5.5rem; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
</head>
<body class="min-h-screen flex flex-col font-sans antialiased text-[#1A1C4B] bg-white">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:bg-[#1A1C4B] focus:text-white focus:px-4 focus:py-2 focus:rounded-lg">Skip to content</a>

    <div class="min-h-screen flex flex-col" x-data="publicLayoutData()">

        <!-- =========================================
            1. HEADER
        ========================================= -->
        <header class="fixed top-0 left-0 w-full bg-white/95 backdrop-blur-md border-b border-[#1A1C4B]/10 z-50">
            <div class="max-w-7xl mx-auto px-5 sm:px-8">
                <div class="flex justify-between items-center h-20 gap-6">

                    <!-- Logo -->
                    <a href="{{ $home }}" class="flex items-center gap-2.5 shrink-0" aria-label="{{ $brandName }} home">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-auto object-contain">
                        @else
                            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M3.5 3.5h8.1a1 1 0 01.7.3l8.4 8.4a1 1 0 010 1.4l-6.6 6.6a1 1 0 01-1.4 0L4.3 11.8a1 1 0 01-.3-.7z" fill="#1A1C4B"/>
                                <circle cx="8" cy="8" r="1.6" fill="#f97316"/>
                            </svg>
                            <span class="text-xl font-extrabold tracking-tight text-[#1A1C4B]">{{ $brandName }}<span class="text-[#f97316]">.</span></span>
                        @endif
                    </a>

                    <!-- Desktop navigation -->
                    <nav class="hidden md:flex items-center gap-8" aria-label="Main">
                        @foreach ($navLinks as $link)
                            <a href="{{ $link['href'] }}"
                                @if ($link['active']) aria-current="page" @endif
                                class="text-sm transition-colors {{ $link['active'] ? 'text-[#f97316] font-bold' : 'text-[#1A1C4B]/75 hover:text-[#1A1C4B] font-medium' }}">
                                {{ $link['name'] }}
                            </a>
                        @endforeach
                    </nav>

                    <!-- Desktop actions -->
                    <div class="hidden md:flex items-center gap-5">
                        @if ($isCustomer)
                            <a href="/dashboard" class="text-sm font-bold text-[#1A1C4B] hover:text-[#f97316] transition-colors">My dashboard</a>
                        @else
                            <a href="/login" class="text-sm font-bold text-[#1A1C4B] hover:text-[#f97316] transition-colors">Sign in</a>
                        @endif
                        <a href="{{ $home }}#pickup" class="{{ $ctaClass }}">Schedule a pickup</a>
                    </div>

                    <!-- Mobile menu button -->
                    <button type="button" class="md:hidden p-2 -mr-2 text-[#1A1C4B]"
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                        :aria-expanded="isMobileMenuOpen" aria-controls="mobile-menu" aria-label="Toggle menu">
                        <svg x-show="!isMobileMenuOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 6h18M3 12h18M3 18h18" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <svg x-show="isMobileMenuOpen" style="display: none;" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile menu -->
            <div id="mobile-menu" x-show="isMobileMenuOpen" x-transition.opacity.duration.150ms style="display: none;"
                @keydown.escape.window="isMobileMenuOpen = false"
                class="md:hidden absolute top-20 left-0 w-full bg-white border-b border-[#1A1C4B]/10 shadow-lg max-h-[calc(100svh-5rem)] overflow-y-auto">
                <nav class="px-5 pt-3 pb-4" aria-label="Mobile">
                    @foreach ($navLinks as $link)
                        <a href="{{ $link['href'] }}" @click="isMobileMenuOpen = false"
                            @if ($link['active']) aria-current="page" @endif
                            class="block py-3.5 text-lg border-b border-[#1A1C4B]/10 {{ $link['active'] ? 'text-[#f97316] font-bold' : 'font-semibold text-[#1A1C4B]' }}">
                            {{ $link['name'] }}
                        </a>
                    @endforeach
                </nav>
                <div class="px-5 pb-6 grid gap-3">
                    <a href="{{ $home }}#pickup" @click="isMobileMenuOpen = false" class="{{ $ctaClass }} py-3.5">Schedule a pickup</a>
                    @if ($isCustomer)
                        <a href="/dashboard" class="inline-flex items-center justify-center border-2 border-[#1A1C4B] text-[#1A1C4B] text-[13px] font-bold py-3 rounded-lg">My dashboard</a>
                    @else
                        <a href="/login" class="inline-flex items-center justify-center border-2 border-[#1A1C4B] text-[#1A1C4B] text-[13px] font-bold py-3 rounded-lg">Sign in / Client portal</a>
                    @endif
                </div>
            </div>
        </header>

        <!-- =========================================
            2. MAIN CONTENT
        ========================================= -->
        <main id="main" class="flex-grow pt-20">
            {{ $slot }}
        </main>

        <!-- =========================================
            3. FOOTER
        ========================================= -->
        <footer class="bg-white border-t border-[#1A1C4B]/10">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 pt-16 pb-12">
                <div class="grid grid-cols-2 md:grid-cols-12 gap-x-6 gap-y-12">

                    <!-- Brand -->
                    <div class="col-span-2 md:col-span-4">
                        <a href="{{ $home }}" class="inline-flex items-center gap-2.5" aria-label="{{ $brandName }} home">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-9 w-auto object-contain">
                            @else
                                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M3.5 3.5h8.1a1 1 0 01.7.3l8.4 8.4a1 1 0 010 1.4l-6.6 6.6a1 1 0 01-1.4 0L4.3 11.8a1 1 0 01-.3-.7z" fill="#1A1C4B"/>
                                    <circle cx="8" cy="8" r="1.6" fill="#f97316"/>
                                </svg>
                                <span class="text-xl font-extrabold tracking-tight">{{ $brandName }}<span class="text-[#f97316]">.</span></span>
                            @endif
                        </a>
                        <p class="mt-4 max-w-xs text-sm leading-relaxed text-[#1A1C4B]/65">
                            Laundry and dry cleaning in Kitengela. Collected from your door, cleaned with care and tracked at every stage.
                        </p>
                        <p class="mt-5 inline-flex items-center gap-2 text-xs font-bold text-[#1A1C4B]">
                            <span class="w-2 h-2 rounded-full bg-[#f97316]"></span> Pickup &amp; delivery within 8 km
                        </p>
                    </div>

                    <!-- Services -->
                    <div class="md:col-span-2">
                        <h3 class="text-sm font-extrabold">Services</h3>
                        <ul class="mt-4 space-y-3 text-sm text-[#1A1C4B]/70">
                            @forelse ($footerServices as $svc)
                                <li><a href="/service?id={{ $svc->id }}" class="hover:text-[#f97316] transition-colors">{{ $svc->name }}</a></li>
                            @empty
                                <li><a href="/services" class="hover:text-[#f97316] transition-colors">Laundry &amp; dry cleaning</a></li>
                            @endforelse
                            <li><a href="/services" class="font-bold text-[#1A1C4B] hover:text-[#f97316] transition-colors">All services &rarr;</a></li>
                        </ul>
                    </div>

                    <!-- Company -->
                    <div class="md:col-span-2">
                        <h3 class="text-sm font-extrabold">Company</h3>
                        <ul class="mt-4 space-y-3 text-sm text-[#1A1C4B]/70">
                            <li><a href="{{ url('/about') }}" class="hover:text-[#f97316] transition-colors">About us</a></li>
                            <li><a href="{{ $home }}#how" class="hover:text-[#f97316] transition-colors">How it works</a></li>
                            <li><a href="{{ $home }}#faq" class="hover:text-[#f97316] transition-colors">FAQs</a></li>
                            <li><a href="{{ url('/contact') }}" class="hover:text-[#f97316] transition-colors">Contact</a></li>
                            <li><a href="/login" class="hover:text-[#f97316] transition-colors">Client portal</a></li>
                        </ul>
                    </div>

                    <!-- Contact + newsletter -->
                    <div class="col-span-2 md:col-span-4">
                        <h3 class="text-sm font-extrabold">Get in touch</h3>
                        <ul class="mt-4 space-y-2 text-sm text-[#1A1C4B]/70">
                            <li><a href="tel:{{ $phoneTel }}" class="font-bold text-[#1A1C4B] hover:text-[#f97316] transition-colors">{{ $phone }}</a></li>
                            <li><a href="mailto:{{ $email }}" class="hover:text-[#f97316] transition-colors break-all">{{ $email }}</a></li>
                            <li>{{ $address }}</li>
                        </ul>

                        <h3 class="mt-8 text-sm font-extrabold">Offers &amp; updates</h3>
                        <form @submit.prevent="handleNewsletterSubmit" class="mt-3 flex gap-2" novalidate>
                            <label for="newsletterEmail" class="sr-only">Email address</label>
                            <input id="newsletterEmail" type="email" required autocomplete="email" placeholder="Your email address" x-model="newsletterEmail"
                                class="min-w-0 flex-1 rounded-lg border border-[#1A1C4B]/20 bg-white px-3.5 py-3 text-sm outline-none focus:border-[#f97316] focus:ring-1 focus:ring-[#f97316] placeholder:text-slate-400 transition-colors">
                            <button type="submit" :disabled="isSubscribing"
                                class="shrink-0 rounded-lg bg-[#1A1C4B] hover:bg-[#25286a] text-white text-[13px] font-bold px-4 transition-colors disabled:opacity-60">
                                <span x-text="isSubscribing ? '...' : 'Join'">Join</span>
                            </button>
                        </form>
                        <p x-show="newsletterMsg.text" style="display: none;" role="status" aria-live="polite"
                            class="mt-2 text-xs font-semibold" :class="newsletterMsg.type === 'success' ? 'text-emerald-600' : 'text-red-600'" x-text="newsletterMsg.text"></p>
                    </div>
                </div>
            </div>

            <!-- Bottom bar -->
            <div class="bg-[#FAF8F5] border-t border-[#1A1C4B]/10">
                <div class="max-w-7xl mx-auto px-5 sm:px-8 py-5 flex flex-col md:flex-row items-center justify-between gap-4">
                    <p class="text-xs text-[#1A1C4B]/55 text-center md:text-left">
                        &copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.
                        <span class="mx-1.5">&middot;</span>
                        <a href="/privacy" class="hover:text-[#1A1C4B] transition-colors">Privacy</a>
                        <span class="mx-1.5">&middot;</span>
                        <a href="/terms" class="hover:text-[#1A1C4B] transition-colors">Terms</a>
                    </p>

                    @if (count($socials))
                        <ul class="flex items-center gap-4">
                            @foreach ($socials as $social)
                                <li>
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}" class="text-[#1A1C4B]/50 hover:text-[#f97316] transition-colors">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $social['svg'] !!}</svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </footer>

        <!-- =========================================
            4. FLOATING WHATSAPP BUTTON
        ========================================= -->
        @if ($waLink)
            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp"
                class="fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-40 bg-[#25D366] hover:bg-[#20bd5a] text-white p-3.5 rounded-full shadow-lg hover:shadow-xl transition-all hover:-translate-y-1 flex items-center justify-center group">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                </svg>
                <span class="hidden sm:block absolute right-full mr-4 bg-white text-[#1A1C4B] text-xs font-bold px-3 py-1.5 rounded-lg shadow border border-slate-100 opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-nowrap">
                    Chat with us
                </span>
            </a>
        @endif

        <!-- Cookie Consent Banner -->
        <x-cookie-consent-banner />

    </div>

    <!-- Alpine.js for interactivity -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function publicLayoutData() {
            return {
                isMobileMenuOpen: false,
                newsletterEmail: '',
                isSubscribing: false,
                newsletterMsg: { type: '', text: '' },

                async handleNewsletterSubmit() {
                    if (this.isSubscribing) return;
                    this.isSubscribing = true;
                    this.newsletterMsg = { type: '', text: '' };

                    try {
                        const response = await fetch('/api/newsletter-subscriptions', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({ email: this.newsletterEmail })
                        });

                        let data = {};
                        try { data = await response.json(); } catch (e) { /* non-JSON response */ }

                        if (!response.ok) {
                            const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                            throw new Error(firstError || data.message || 'Failed to subscribe. Please try again.');
                        }

                        this.newsletterMsg = { type: 'success', text: 'Thank you for subscribing!' };
                        this.newsletterEmail = '';
                    } catch (err) {
                        this.newsletterMsg = { type: 'error', text: err.message };
                    } finally {
                        this.isSubscribing = false;
                    }
                }
            }
        }
    </script>
</body>
</html>