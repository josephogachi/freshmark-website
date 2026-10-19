@props(['title' => 'FreshMark Dry Cleaners'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    
    <!-- Tailwind CSS CDN (or your compiled app.css) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen flex flex-col font-sans antialiased text-slate-800 bg-[#F4F5F7] dark:bg-slate-900 dark:text-slate-100">

    <div class="min-h-screen flex flex-col font-sans antialiased text-slate-800 bg-[#F4F5F7] dark:bg-slate-900 dark:text-slate-100" x-data="publicLayoutData()">
        
        <!-- =========================================
            1. HEADER (Minimalist & Responsive)
        ========================================= -->
        <header class="fixed top-0 left-0 w-full bg-white/90 dark:bg-slate-800/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-700 z-50 transition-all">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-20">
                    
                    <!-- Logo Area -->
                    <div class="flex-shrink-0 flex items-center">
                        <a href="/">
                            <template x-if="settings.logo_url">
                                <img :src="settings.logo_url" :alt="settings.company_name || 'Company Logo'" class="h-8 w-auto object-contain">
                            </template>
                            <template x-if="!settings.logo_url">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-sm flex items-center justify-center font-medium text-lg bg-[#1A1C4B] text-white dark:bg-indigo-600" x-text="settings.company_name ? settings.company_name.charAt(0).toUpperCase() : 'F'"></span>
                                    <span class="font-semibold text-xl tracking-tight text-[#1A1C4B] dark:text-white" x-text="settings.company_name || 'FreshMark'"></span>
                                </div>
                            </template>
                        </a>
                    </div>

                    <!-- Desktop Navigation -->
                    <nav class="hidden md:flex space-x-8">
                        <template x-for="link in navLinks" :key="link.path">
                            <a 
                                :href="link.path"
                                :class="window.location.pathname === link.path ? 'text-[#f97316] font-medium' : 'text-slate-500 dark:text-slate-400 hover:text-[#1A1C4B] dark:hover:text-white font-normal'"
                                class="text-sm transition-colors"
                                x-text="link.name"
                            ></a>
                        </template>
                    </nav>

                    <!-- Desktop Actions -->
                    <div class="hidden md:flex items-center space-x-4">
                        <a 
                            href="/login" 
                            class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#1A1C4B] dark:hover:text-white transition-colors"
                        >
                            Sign In
                        </a>
                    </div>

                    <!-- Mobile menu button -->
                    <div class="flex items-center md:hidden">
                        <button 
                            @click="isMobileMenuOpen = !isMobileMenuOpen"
                            class="text-slate-500 dark:text-slate-400 hover:text-[#1A1C4B] dark:hover:text-white p-2"
                        >
                            <!-- Menu Icon -->
                            <svg x-show="!isMobileMenuOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <line x1="3" y1="12" x2="21" y2="12" stroke-linecap="round" stroke-linejoin="round" />
                                <line x1="3" y1="6" x2="21" y2="6" stroke-linecap="round" stroke-linejoin="round" />
                                <line x1="3" y1="18" x2="21" y2="18" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <!-- X Icon -->
                            <svg x-show="isMobileMenuOpen" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Navigation Dropdown -->
            <div x-show="isMobileMenuOpen" class="md:hidden bg-white dark:bg-slate-800 border-t border-slate-100 dark:border-slate-700 px-4 pt-2 pb-6 space-y-1 shadow-lg absolute w-full left-0" style="display: none;">
                <template x-for="link in navLinks" :key="link.path">
                    <a
                        :href="link.path"
                        @click="isMobileMenuOpen = false"
                        :class="window.location.pathname === link.path ? 'bg-orange-50 dark:bg-orange-500/10 text-[#f97316] font-medium' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-[#1A1C4B] font-normal'"
                        class="block px-3 py-3 rounded-sm text-sm"
                        x-text="link.name"
                    ></a>
                </template>
                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700">
                    <a
                        href="/login"
                        @click="isMobileMenuOpen = false"
                        class="block w-full text-center bg-slate-100 dark:bg-slate-700 text-[#1A1C4B] dark:text-white px-3 py-3 rounded-sm text-sm font-medium hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors"
                    >
                        Sign In / Client Portal
                    </a>
                </div>
            </div>
        </header>

        <!-- =========================================
            2. MAIN CONTENT
        ========================================= -->
        <main class="flex-grow pt-20">
            {{ $slot }}
        </main>

        <!-- =========================================
            3. MINIMALIST DARK FOOTER & NEWSLETTER
        ========================================= -->
        <footer class="bg-[#0a0f24] text-slate-300 pt-16 pb-8 border-t border-[#0a0f24]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-12 md:gap-8 mb-12">
                    
                    <!-- Brand & Intro -->
                    <div class="md:col-span-4">
                        <div class="mb-5 inline-block">
                            <template x-if="settings.logo_url">
                                <img :src="settings.logo_url" :alt="settings.company_name || 'Company Logo'" class="h-8 w-auto object-contain">
                            </template>
                            <template x-if="!settings.logo_url">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-sm flex items-center justify-center font-medium text-lg bg-white text-[#0a0f24]" x-text="settings.company_name ? settings.company_name.charAt(0).toUpperCase() : 'F'"></span>
                                    <span class="font-semibold text-xl tracking-tight text-white" x-text="settings.company_name || 'FreshMark'"></span>
                                </div>
                            </template>
                        </div>
                        <p class="text-sm text-slate-400 font-normal leading-relaxed mb-6 pr-4">
                            Premium dry cleaning and laundry services in Kenya. Redefining garment care with convenience, precision, and state-of-the-art tracking.
                        </p>
                        <template x-if="settings.support_email">
                            <p class="text-sm text-slate-300 font-medium" x-text="settings.support_email"></p>
                        </template>
                    </div>

                    <!-- Quick Links -->
                    <div class="md:col-span-3 md:col-start-6">
                        <h4 class="text-xs font-semibold text-white uppercase tracking-wider mb-5">Quick Links</h4>
                        <ul class="space-y-3">
                            <template x-for="link in navLinks" :key="link.path">
                                <li>
                                    <a :href="link.path" class="text-sm text-slate-400 hover:text-[#f97316] transition-colors font-normal" x-text="link.name"></a>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- Newsletter Subscription -->
                    <div class="md:col-span-4">
                        <h4 class="text-xs font-semibold text-white uppercase tracking-wider mb-5">Subscribe to Offers</h4>
                        <p class="text-sm text-slate-400 font-normal mb-4">
                            Join our newsletter for exclusive laundry discounts and updates.
                        </p>
                        
                        <form @submit.prevent="handleNewsletterSubmit" class="relative">
                            <input
                                type="email"
                                required
                                placeholder="Your email address"
                                x-model="newsletterEmail"
                                class="w-full bg-white/5 border border-white/10 text-white placeholder-slate-500 text-sm rounded-sm pl-4 pr-12 py-3 outline-none focus:bg-white/10 focus:border-[#f97316] focus:ring-1 focus:ring-[#f97316] transition-all font-normal"
                            />
                            <button
                                type="submit"
                                :disabled="isSubscribing"
                                class="absolute right-1.5 top-1.5 bottom-1.5 w-10 bg-[#f97316] hover:bg-[#ea580c] text-white rounded-sm flex items-center justify-center transition-colors disabled:opacity-50 cursor-pointer"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <line x1="22" y1="2" x2="11" y2="13" stroke-linecap="round" stroke-linejoin="round" />
                                    <polygon points="22 2 15 22 11 13 2 9 22 2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </form>
                        
                        <template x-if="newsletterMsg.text">
                            <p class="mt-2 text-xs font-medium" :class="newsletterMsg.type === 'success' ? 'text-emerald-400' : 'text-rose-400'" x-text="newsletterMsg.text"></p>
                        </template>
                    </div>
                </div>

                <div class="border-t border-white/10 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                    <p class="text-xs text-slate-500 font-normal">
                        &copy; <span x-text="new Date().getFullYear()"></span> <span x-text="settings.company_name || 'FreshMark Dry Cleaners'"></span>. All rights reserved.
                    </p>
                    <div class="flex gap-4">
                        <a href="/privacy" class="text-xs text-slate-500 hover:text-slate-300 font-normal transition-colors">Privacy Policy</a>
                        <a href="/terms" class="text-xs text-slate-500 hover:text-slate-300 font-normal transition-colors">Terms of Service</a>
                    </div>
                </div>
            </div>
        </footer>

        <!-- =========================================
            4. FLOATING WHATSAPP BUTTON
        ========================================= -->
        <template x-if="settings.contact_phone || settings.whatsapp_number">
            <a 
                :href="getWhatsAppLink(settings.whatsapp_number || settings.contact_phone)"
                target="_blank" 
                rel="noreferrer"
                class="fixed bottom-6 right-6 z-50 bg-[#25D366] hover:bg-[#20bd5a] text-white p-3.5 rounded-full shadow-lg hover:shadow-xl transition-all hover:-translate-y-1 flex items-center justify-center group"
                aria-label="Chat with us on WhatsApp"
            >
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                </svg>
                
                <!-- Tooltip on hover -->
                <span class="absolute right-full mr-4 bg-white text-slate-700 text-xs font-medium px-3 py-1.5 rounded-sm shadow-sm border border-slate-100 opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity whitespace-nowrap">
                    Chat with us
                </span>
            </a>
        </template>

        <!-- Cookie Consent Banner -->
        <x-cookie-consent-banner />

    </div>

    <!-- Alpine.js for interactivity -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function publicLayoutData() {
            return {
                isMobileMenuOpen: false,
                settings: {},
                newsletterEmail: '',
                isSubscribing: false,
                newsletterMsg: { type: '', text: '' },
                navLinks: [
                    { name: 'Home', path: '/' },
                    { name: 'Services', path: '/services' },
                    { name: 'About Us', path: '/about' },
                    { name: 'Contact', path: '/contact' },
                ],
                async init() {
                    try {
                        const res = await fetch('/api/settings', {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.settings = data || {};
                        }
                    } catch (err) {
                        console.error('Failed to load settings', err);
                    }
                },
                getWhatsAppLink(phone) {
                    if (!phone) return '#';
                    let cleaned = phone.replace(/\D/g, '');
                    if (cleaned.startsWith('0')) {
                        cleaned = '254' + cleaned.substring(1);
                    }
                    return `https://wa.me/${cleaned}`;
                },
                async handleNewsletterSubmit() {
                    this.isSubscribing = true;
                    this.newsletterMsg = { type: '', text: '' };

                    try {
                        const response = await fetch('/api/newsletter-subscriptions', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({ email: this.newsletterEmail })
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.message || 'Failed to subscribe. Please try again.');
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