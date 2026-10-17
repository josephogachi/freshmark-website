<x-layouts.app title="About Us | FreshMark Dry Cleaners">

@php
    // Fetch global settings
    $settings = \App\Models\Setting::first() ?? (object)[];
    $businessName = $settings->business_name ?? 'FreshMark';
    $logoUrl = $settings->logo_url ?? null;

    // Helper to format image URLs
    $getImageUrl = function($key) use ($settings) {
        $val = $settings->$key ?? null;
        if (!$val) return null;
        if (str_starts_with($val, 'http')) return $val;
        return 'https://api.freshmarkdrycleaners.co.ke/storage/' . $val;
    };

    // Build the gallery array (removing any empty items and resetting array keys to 0, 1, 2...)
    $galleryImages = array_values(array_filter([
        $getImageUrl('about_gallery_url_1') ?: $getImageUrl('about_gallery_file_1'),
        $getImageUrl('about_gallery_url_2') ?: $getImageUrl('about_gallery_file_2'),
        $getImageUrl('about_gallery_url_3') ?: $getImageUrl('about_gallery_file_3'),
        $getImageUrl('about_gallery_url_4') ?: $getImageUrl('about_gallery_file_4'),
    ]));
    
    $galleryCount = count($galleryImages);
@endphp

<div class="w-full bg-[#F4F5F7] font-sans text-slate-800">
      
    <!-- =========================================
         1. HERO SECTION (Minimalist Typography)
    ========================================= -->
    <section class="relative bg-white border-b border-slate-200 overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-30"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 md:py-28 relative z-10">
            <div class="max-w-3xl">
                <span class="inline-block py-1 px-3 rounded-sm bg-orange-50 text-[#f97316] text-xs font-semibold uppercase tracking-widest mb-6 border border-orange-100">
                    Our Story
                </span>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-semibold text-[#1A1C4B] tracking-tight leading-tight mb-6">
                    Redefining Garment Care for the Modern Lifestyle.
                </h1>
                <p class="text-base md:text-lg text-slate-500 font-normal leading-relaxed max-w-2xl">
                    {{ $businessName }} was born out of a simple necessity: the need for a reliable, high-quality laundry service that fits seamlessly into busy schedules. We blend traditional fabric care expertise with modern technology to deliver unparalleled convenience across Kenya.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================
         2. MISSION & VISION
    ========================================= -->
    <section class="py-16 md:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 lg:gap-20 items-center">
                
                <div class="relative aspect-square md:aspect-auto md:h-[450px] bg-white rounded-sm border border-slate-200 shadow-sm flex items-center justify-center p-8 overflow-hidden">
                    <div class="absolute inset-0 bg-slate-50/50"></div>
                    <div class="relative z-10 text-center">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo" class="h-16 w-auto object-contain mx-auto mb-4" />
                        @else
                            <div class="w-16 h-16 rounded-sm bg-[#1A1C4B] text-white flex items-center justify-center text-3xl font-bold mx-auto mb-4 shadow-sm">
                                {{ substr($businessName, 0, 1) }}
                            </div>
                        @endif
                        <h3 class="text-xl font-semibold text-[#1A1C4B] tracking-tight">{{ $businessName }}</h3>
                        <p class="text-xs text-slate-400 uppercase tracking-widest mt-1">Excellence in Fabric Care</p>
                    </div>
                </div>

                <div class="space-y-10">
                    <div>
                        <h2 class="text-2xl font-semibold text-[#1A1C4B] tracking-tight mb-3">Our Mission</h2>
                        <p class="text-sm text-slate-600 leading-relaxed font-normal">
                            To provide a flawless, tech-enabled laundry experience that gives our clients their time back. We handle every garment with precision, ensuring that you always step out looking your absolute best, without the hassle of traditional laundry days.
                        </p>
                    </div>

                    <div>
                        <h2 class="text-2xl font-semibold text-[#1A1C4B] tracking-tight mb-3">The Standard</h2>
                        <p class="text-sm text-slate-600 leading-relaxed font-normal">
                            We don't just wash clothes; we care for fabrics. From delicate silks to heavy drapery, our facility is equipped with state-of-the-art cleaning technology. Combined with our strict quality control processes, we ensure your items are returned spotless, fresh, and perfectly pressed.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =========================================
         3. CREATIVE ASYMMETRIC IMAGE GALLERY
    ========================================= -->
    @if($galleryCount > 0)
        <section class="bg-white border-y border-slate-200 py-20 md:py-28">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between mb-16 gap-6">
                    <div>
                        <span class="text-xs font-semibold text-[#f97316] uppercase tracking-widest block mb-2">Visual Showcase</span>
                        <h2 class="text-3xl md:text-4xl font-semibold text-[#1A1C4B] tracking-tight">Inside the Facility</h2>
                    </div>
                    <p class="text-sm text-slate-500 max-w-md font-normal">
                        A glimpse into our clean operational spaces, modern machinery, and meticulous handling processes.
                    </p>
                </div>

                <!-- Creative Asymmetric Grid Layout -->
                @if($galleryCount === 1)
                    <div class="max-w-4xl mx-auto h-[400px] md:h-[500px] rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50">
                        <img src="{{ $galleryImages[0] }}" alt="Facility View" class="w-full h-full object-cover" />
                    </div>
                @elseif($galleryCount === 2)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 h-[400px]">
                        @foreach($galleryImages as $idx => $img)
                            <div class="rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50 h-full">
                                <img src="{{ $img }}" alt="Facility View {{ $idx + 1 }}" class="w-full h-full object-cover" />
                            </div>
                        @endforeach
                    </div>
                @elseif($galleryCount === 3)
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 h-[400px]">
                        <div class="md:col-span-2 rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50 h-full">
                            <img src="{{ $galleryImages[0] }}" alt="Facility View 1" class="w-full h-full object-cover" />
                        </div>
                        <div class="flex flex-col gap-6 h-full">
                            <div class="flex-1 rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50">
                                <img src="{{ $galleryImages[1] }}" alt="Facility View 2" class="w-full h-full object-cover" />
                            </div>
                            <div class="flex-1 rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50">
                                <img src="{{ $galleryImages[2] }}" alt="Facility View 3" class="w-full h-full object-cover" />
                            </div>
                        </div>
                    </div>
                @elseif($galleryCount >= 4)
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                        <!-- Large Featured Left Image -->
                        <div class="md:col-span-7 h-[350px] md:h-[500px] rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50">
                            <img src="{{ $galleryImages[0] }}" alt="Facility Feature 1" class="w-full h-full object-cover" />
                        </div>

                        <!-- Stacked Right Column -->
                        <div class="md:col-span-5 flex flex-col gap-6">
                            <div class="h-[160px] md:h-[238px] rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50">
                                <img src="{{ $galleryImages[1] }}" alt="Facility Feature 2" class="w-full h-full object-cover" />
                            </div>
                            <div class="grid grid-cols-2 gap-6 h-[160px] md:h-[238px]">
                                <div class="rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50 h-full">
                                    <img src="{{ $galleryImages[2] }}" alt="Facility Feature 3" class="w-full h-full object-cover" />
                                </div>
                                <div class="rounded-sm overflow-hidden border border-slate-200 shadow-sm bg-slate-50 h-full">
                                    <img src="{{ $galleryImages[3] }}" alt="Facility Feature 4" class="w-full h-full object-cover" />
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <!-- =========================================
         4. CORE VALUES GRID
    ========================================= -->
    <section class="py-20 md:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="text-center max-w-2xl mx-auto mb-16">
                <span class="text-xs font-semibold text-[#f97316] uppercase tracking-widest block mb-2">Our Pillars</span>
                <h2 class="text-3xl font-semibold text-[#1A1C4B] tracking-tight mb-4">Why Choose Us?</h2>
                <p class="text-sm text-slate-500 font-normal">
                    We have built our service around four core pillars designed to provide you with total peace of mind.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Value 1 -->
                <div class="bg-white p-8 rounded-sm border border-slate-200 shadow-sm transition-colors hover:border-[#1A1C4B]">
                    <div class="w-12 h-12 bg-slate-50 rounded-sm border border-slate-100 flex items-center justify-center text-[#1A1C4B] mb-6">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-[#1A1C4B] mb-3">Uncompromising Quality</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        We utilize premium, industry-grade solvents and meticulous inspection processes to ensure superior cleaning results.
                    </p>
                </div>

                <!-- Value 2 -->
                <div class="bg-white p-8 rounded-sm border border-slate-200 shadow-sm transition-colors hover:border-[#1A1C4B]">
                    <div class="w-12 h-12 bg-slate-50 rounded-sm border border-slate-100 flex items-center justify-center text-[#f97316] mb-6">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="5" y="2" width="14" height="20" rx="2" ry="2" stroke-linecap="round" stroke-linejoin="round" />
                            <line x1="12" y1="18" x2="12.01" y2="18" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-[#1A1C4B] mb-3">Tech-Driven Transparency</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Through our client portal, you can track your garments in real-time—from washing to drying, to ready for delivery.
                    </p>
                </div>

                <!-- Value 3 -->
                <div class="bg-white p-8 rounded-sm border border-slate-200 shadow-sm transition-colors hover:border-[#1A1C4B]">
                    <div class="w-12 h-12 bg-slate-50 rounded-sm border border-slate-100 flex items-center justify-center text-[#1A1C4B] mb-6">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="10" stroke-linecap="round" stroke-linejoin="round" />
                            <polyline points="12 6 12 12 16 14" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-[#1A1C4B] mb-3">Time-Saving Convenience</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Schedule pickups online in seconds. We collect from your door and deliver back perfectly pressed and packaged.
                    </p>
                </div>

                <!-- Value 4 -->
                <div class="bg-white p-8 rounded-sm border border-slate-200 shadow-sm transition-colors hover:border-[#1A1C4B]">
                    <div class="w-12 h-12 bg-slate-50 rounded-sm border border-slate-100 flex items-center justify-center text-emerald-600 mb-6">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M11 20A7 7 0 014 13V4l9 9" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M11 20A7 7 0 0018 13V4l-9 9" stroke-linecap="round" stroke-linejoin="round" />
                            <line x1="11" y1="20" x2="11" y2="13" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-[#1A1C4B] mb-3">Eco-Conscious Care</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        We prioritize eco-friendly detergents and highly efficient machines that are gentle on your fabrics and the environment.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================
         5. CALL TO ACTION
    ========================================= -->
    <section class="py-20 bg-[#1A1C4B] text-white text-center">
        <div class="max-w-3xl mx-auto px-4 sm:px-6">
            <h2 class="text-3xl font-semibold tracking-tight mb-4">Experience the Difference.</h2>
            <p class="text-sm text-slate-300 font-normal mb-8 max-w-xl mx-auto leading-relaxed">
                Ready to take laundry off your to-do list? Create an account today to schedule your first pickup and start earning loyalty points.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a 
                    href="/login" 
                    class="w-full sm:w-auto bg-[#f97316] hover:bg-[#ea580c] text-white font-semibold py-3 px-8 rounded-sm text-sm transition-colors flex items-center justify-center gap-2"
                >
                    Client Portal
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <line x1="5" y1="12" x2="19" y2="12" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline points="12 5 19 12 12 19" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
                <a 
                    href="/services" 
                    class="w-full sm:w-auto bg-transparent border border-white/20 hover:bg-white/10 text-white font-semibold py-3 px-8 rounded-sm text-sm transition-colors flex items-center justify-center"
                >
                    View Pricing
                </a>
            </div>
        </div>
    </section>

</div>
</x-layouts.app>