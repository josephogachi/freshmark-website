<x-layouts.app title="FreshMark Dry Cleaners | Smart Laundry">
@php
    // 1. Server-Side Data Fetching
    $settings = \App\Models\Setting::first() ?? (object)[];
    
    // Use the DB facade to pull from service_types instead of the missing model
    $services = \Illuminate\Support\Facades\DB::table('service_types')->take(4)->get();
    
    // Fallback if DB doesn't have services yet
    if ($services->isEmpty()) {
        $services = collect([
            (object)['id' => 1, 'name' => 'Dry Cleaning', 'description' => 'Premium care tailored for your garments.', 'image_url' => ''],
            (object)['id' => 2, 'name' => 'Wash & Fold', 'description' => 'Standard everyday laundry.', 'image_url' => ''],
        ]);
    }

    // Dynamic Icon Helper Function
    function getServiceIcon($name) {
        $lower = strtolower($name);
        if (str_contains($lower, 'iron')) return '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11.5V14m0-2.5v-6a1.5 1.5 0 113 0m-3 6a1.5 1.5 0 00-3 0v2a7.5 7.5 0 0015 0v-5a1.5 1.5 0 00-3 0m-6-3V11m0-5.5v-1a1.5 1.5 0 013 0v1m0 8V11m0-5.5v-1a1.5 1.5 0 013 0v1m0 4V11"></path></svg>';
        if (str_contains($lower, 'duvet') || str_contains($lower, 'bed')) return '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12V8H6a2 2 0 00-2 2v2m16 0v5M4 12v5m16 0H4m16 0v2M4 17v2m4-2v-4m8 4v-4"></path></svg>';
        if (str_contains($lower, 'carpet')) return '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>';
        if (str_contains($lower, 'dry clean')) return '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>';
        return '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>';
    }

    $serviceLabels = ['One', 'Two', 'Three', 'Four'];
@endphp

<div class="w-full overflow-x-hidden">

    <!-- CSS Animations -->
    <style>
        @keyframes float1 { 0% { transform: translateY(0px) ease-in-out; } 50% { transform: translateY(-15px) ease-in-out; } 100% { transform: translateY(0px) ease-in-out; } }
        @keyframes float2 { 0% { transform: translateY(0px) ease-in-out; } 50% { transform: translateY(-10px) ease-in-out; } 100% { transform: translateY(0px) ease-in-out; } }
        @keyframes float3 { 0% { transform: translateY(0px) rotate(0deg) ease-in-out; } 50% { transform: translateY(-20px) rotate(2deg) ease-in-out; } 100% { transform: translateY(0px) rotate(0deg) ease-in-out; } }
        .animate-float-1 { animation: float1 4s infinite; }
        .animate-float-2 { animation: float2 5s infinite; animation-delay: 1s; }
        .animate-float-3 { animation: float3 6s infinite; animation-delay: 0.5s; }
        
        @keyframes fmFloatY { 0%, 100% { transform: translateY(0px) scale(1); } 50% { transform: translateY(-16px) scale(1.04); } }
        .fm-float-slow { animation: fmFloatY 10s ease-in-out infinite; }
        .fm-float-med  { animation: fmFloatY 7.5s ease-in-out infinite; }
        .fm-float-fast { animation: fmFloatY 5.5s ease-in-out infinite; }
    </style>

    <!-- PROMO MODAL (Alpine.js controls the 60-second delay) -->
    @if(isset($settings->promo_banner_type) && $settings->promo_banner_type === 'active' && isset($settings->promo_banner_image))
        <div x-data="{ showPromoModal: false }" x-init="setTimeout(() => showPromoModal = true, 60000)">
            <div x-show="showPromoModal" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4 transition-opacity">
                <div class="relative w-full max-w-[480px] aspect-square bg-white rounded-none shadow-2xl overflow-hidden flex flex-col transform transition-all">
                    <button @click="showPromoModal = false" class="absolute top-3 right-3 z-10 w-9 h-9 bg-black/40 hover:bg-black/60 text-white rounded-none flex items-center justify-center transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                    <a href="{{ $settings->promo_banner_link ?? '/login' }}" @click="showPromoModal = false" class="block w-full h-full">
                        <img 
                            src="{{ str_starts_with($settings->promo_banner_image, 'http') ? $settings->promo_banner_image : 'https://api.freshmarkdrycleaners.co.ke/storage/' .$settings->promo_banner_image }}" 
                            alt="Special Promotion" 
                            class="w-full h-full object-cover"
                        />
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- 1. HERO SECTION -->
    <section class="relative min-h-[85vh] lg:min-h-[90vh] pt-20 pb-28 flex items-center overflow-hidden bg-[#FAFBFF]">
        <div class="absolute top-0 right-0 w-[50vw] h-[50vw] max-w-[600px] bg-amber-100/50 rounded-full blur-[100px] -translate-y-1/4 translate-x-1/4 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-[40vw] h-[40vw] max-w-[500px] bg-indigo-100/50 rounded-full blur-[100px] translate-y-1/4 -translate-x-1/4 pointer-events-none"></div>
        
        <div class="relative max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 w-full flex flex-col lg:flex-row items-center gap-14 lg:gap-8 z-10">
            
            <!-- Left Content Area -->
            <div class="w-full lg:w-1/2 text-center lg:text-left pt-8 lg:pt-0">
                <h1 class="text-5xl sm:text-6xl lg:text-[4.5rem] font-black text-[#1a1c4b] leading-[1.1] tracking-tight mb-8">
                    {{ $settings->hero_heading_1 ?? 'Versatile App For' }} <br class="hidden sm:block" />
                    <span class="relative inline-block mt-2">
                        {{ $settings->hero_heading_2 ?? 'Smart Laundry' }}
                        <svg class="absolute -bottom-2 left-0 w-full h-3 text-amber-400" viewBox="0 0 100 10" preserveAspectRatio="none">
                            <path d="M0 5 Q 50 10 100 5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </span>
                </h1>
                
                <p class="text-lg text-slate-500 font-medium mb-12 max-w-lg mx-auto lg:mx-0 leading-relaxed">
                    {{ $settings->hero_description ?? 'We handle the dirty work. Schedule a pickup, track your delivery, and enjoy fresh, folded laundry delivered straight to your door in Kitengela.' }}
                </p>
                
                <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-5">
                    <button onclick="document.getElementById('booking-form').scrollIntoView({ behavior: 'smooth' })" class="w-full sm:w-auto bg-[#1a1c4b] hover:bg-indigo-900 text-white font-black py-4 px-8 rounded-2xl shadow-[0_10px_30px_rgba(26,28,75,0.2)] transition-all hover:-translate-y-1">
                        Schedule Pickup
                    </button>
                    <div class="flex items-center gap-3 px-4 py-2">
                        <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-500 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                            </svg>
                        </div>
                        <span class="font-bold text-[#1a1c4b] text-lg">{{ $settings->contact_phone ?? '0729 998 509' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Image Area -->
            <div class="w-full lg:w-1/2 relative h-[450px] lg:h-[600px] flex items-center justify-center">
                <img src="/lady-transparent.png" alt="Happy Customer" class="relative z-20 h-full w-auto object-contain drop-shadow-[0_30px_50px_rgba(0,0,0,0.15)]" onerror="this.src='https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=800&auto=format&fit=crop&bg=transparent'; this.className='relative z-20 h-[80%] rounded-full object-cover shadow-2xl';"/>

                <div class="absolute top-[10%] left-[-2%] sm:left-[10%] z-30 animate-float-1 flex items-center gap-2 sm:gap-3 bg-white/90 backdrop-blur-md px-3 sm:px-5 py-2 sm:py-3 rounded-xl sm:rounded-2xl shadow-xl border border-white scale-75 sm:scale-100 origin-left">
                    <div class="w-6 h-6 sm:w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <span class="font-bold text-[#1a1c4b] text-xs sm:text-sm whitespace-nowrap">Express Turnaround</span>
                </div>

                <div class="absolute bottom-[10%] left-[-5%] sm:-left-[5%] z-30 animate-float-2 bg-white/90 backdrop-blur-md p-3 sm:p-4 rounded-[1rem] sm:rounded-3xl shadow-xl border border-white text-center flex flex-col items-center scale-90 sm:scale-100">
                    <div class="relative w-12 h-12 sm:w-16 sm:h-16 flex items-center justify-center mb-1 sm:mb-2">
                        <svg class="w-full h-full transform -rotate-90 absolute" viewBox="0 0 36 36">
                            <path stroke-dasharray="100, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#E2E8F0" stroke-width="3" />
                            <path stroke-dasharray="95, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#f97316" stroke-width="3" class="drop-shadow-sm" />
                        </svg>
                        <span class="font-black text-[#1a1c4b] text-xs sm:text-sm relative z-10">4.9</span>
                    </div>
                    <span class="text-[9px] sm:text-[10px] font-black text-slate-500 uppercase tracking-widest">User Rating</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. THE BOOKING WIDGET (Alpine.js Geofencing) -->
    <section id="booking-form" class="relative z-40 max-w-5xl mx-auto px-4 sm:px-6 -mt-12 md:-mt-16 mb-16 md:mb-24" x-data="bookingWidget()">
        <div class="bg-[#1A1C4B] rounded-md shadow-2xl p-6 md:p-8 relative overflow-hidden border border-[#2e3176]">
            
            <div class="relative z-10 flex items-center gap-3 mb-6 border-b border-[#2e3176] pb-4">
                <div class="w-10 h-10 bg-white/5 border border-white/10 text-[#f97316] rounded-sm flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-white tracking-tight">Schedule Pickup</h2>
                    <p class="text-[10px] font-semibold text-[#f97316] uppercase tracking-wider mt-0.5">Kitengela Express Service</p>
                </div>
            </div>

            <form @submit.prevent="submitOrder" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end relative z-10">
                
                <!-- Location Detection -->
                <div class="w-full">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Your Location</label>
                    <button
                        type="button"
                        @click="detectLocation()"
                        :disabled="locating"
                        class="w-full rounded-sm px-4 transition-colors font-medium text-sm border flex items-center justify-center gap-2.5 h-[42px] shadow-sm"
                        :class="distanceKm !== null ? (isOutOfZone ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700') : 'bg-white border-slate-200 hover:bg-slate-50 text-slate-700'"
                    >
                        <template x-if="locating">
                            <div class="flex items-center gap-2">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#f97316] opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#f97316]"></span>
                                </span>
                                <span>Locating...</span>
                            </div>
                        </template>
                        <template x-if="!locating && distanceKm !== null">
                            <div class="flex items-center gap-2">
                                <svg x-show="isOutOfZone" class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <svg x-show="!isOutOfZone" class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span class="truncate" x-text="isOutOfZone ? `Out of Zone (${distanceKm}km)` : `In Range (${distanceKm}km)`"></span>
                            </div>
                        </template>
                        <template x-if="!locating && distanceKm === null">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                <span class="truncate">Detect Location</span>
                            </div>
                        </template>
                    </button>
                </div>

                <div class="w-full relative">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Pickup Time</label>
                    <input type="datetime-local" x-model="pickupDate" required class="w-full bg-white border border-slate-200 rounded-sm px-3 h-[42px] text-sm focus:ring-1 focus:ring-[#f97316] outline-none text-slate-900 font-medium shadow-sm" />
                </div>

                <div class="w-full relative">
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Delivery Address</label>
                    <input type="text" placeholder="Total Station, House 4B" x-model="pickupAddress" required class="w-full bg-white border border-slate-200 rounded-sm px-3 h-[42px] text-sm focus:ring-1 focus:ring-[#f97316] outline-none text-slate-900 font-medium shadow-sm placeholder:text-slate-400" />
                </div>

                <div class="w-full">
                    <button type="submit" :disabled="isOutOfZone || distanceKm === null" class="w-full font-semibold uppercase tracking-wider text-xs rounded-sm h-[42px] transition-colors flex items-center justify-center gap-2 shadow-sm" :class="isOutOfZone || distanceKm === null ? 'bg-slate-800 text-slate-500 cursor-not-allowed border border-slate-700' : 'bg-[#f97316] hover:bg-[#ea580c] text-white border border-[#f97316]'">
                        <span x-text="isOutOfZone ? 'Service Unavailable' : distanceKm === null ? 'Verify Location' : 'Confirm Request'"></span>
                        <svg x-show="!isOutOfZone && distanceKm !== null" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </button>
                </div>
            </form>
            
            <div x-show="isOutOfZone && distanceKm !== null" style="display:none;" class="mt-5 p-4 bg-[#f97316]/10 border border-[#f97316]/20 rounded-sm flex items-start gap-3 relative z-10">
                <svg class="text-[#f97316] w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <h4 class="text-sm font-semibold text-white">Location Outside Service Area</h4>
                    <p class="text-xs text-slate-300 mt-1 leading-relaxed">
                        Currently, our Express pickup service is optimized for a strict operational radius. Your location is detected at <strong class="text-white" x-text="distanceKm + 'km'"></strong> away. You are welcome to drop off your items at our store.
                    </p>
                </div>
            </div>
            
            <p x-show="locationError" style="display:none;" x-text="locationError" class="text-red-400 text-xs font-medium mt-4 text-center w-full relative z-10"></p>
        </div>
    </section>

    <!-- 4. PREMIUM STATS SECTION (Alpine Animated Numbers) -->
    <section class="relative py-16 md:py-24 bg-[#1A1C4B] overflow-hidden">
        <div class="absolute inset-0 opacity-[0.12] bg-[url('https://images.unsplash.com/photo-1542296332-2e4473faf563?q=80&w=2000&auto=format&fit=crop')] bg-cover bg-center"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="flex flex-wrap justify-center gap-4 sm:gap-6">
                
                <div class="flex items-center gap-4 bg-white/5 border border-white/10 rounded-md p-6 min-w-[240px] flex-1">
                    <div class="text-[#f97316]"><svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                    <div>
                        <h3 class="text-3xl font-semibold text-white tracking-tight" x-data="animatedNumber(2)" x-text="value + '+'">0+</h3>
                        <p class="text-slate-300 text-xs font-medium uppercase tracking-wider mt-0.5">Years in business</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 bg-white/5 border border-white/10 rounded-md p-6 min-w-[240px] flex-1">
                    <div class="text-[#f97316]"><svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg></div>
                    <div>
                        <h3 class="text-3xl font-semibold text-white tracking-tight" x-data="animatedNumber(500)" x-text="value + '+'">0+</h3>
                        <p class="text-slate-300 text-xs font-medium uppercase tracking-wider mt-0.5">Customers served</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 bg-white/5 border border-white/10 rounded-md p-6 min-w-[240px] flex-1">
                    <div class="text-[#f97316]"><svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                    <div>
                        <h3 class="text-3xl font-semibold text-white tracking-tight" x-data="animatedNumber(900)" x-text="value + '+'">0+</h3>
                        <p class="text-slate-300 text-xs font-medium uppercase tracking-wider mt-0.5">Orders completed</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 5. SERVICES SECTION -->
    <section class="relative py-24 md:py-32 bg-white overflow-hidden">
        <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <span class="inline-block bg-orange-500 text-white text-[10px] font-black uppercase tracking-widest px-4 py-1.5 rounded-full mb-4 shadow-sm">Our Services</span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#1a1c4b] tracking-tight mb-4">Wide Variety of Garment Services</h2>
            </div>

            <div class="flex overflow-x-auto gap-8 pb-12 snap-x snap-mandatory hide-scrollbar -mx-5 px-5 sm:mx-0 sm:px-0">
                @foreach($services as $index =>$service)
                <div class="group flex flex-col relative min-w-[85vw] sm:min-w-[340px] snap-center">
                    <div class="w-full h-64 overflow-hidden rounded-t-[1.5rem] bg-slate-100">
                        <img src="{{ $service->image_url ?: 'https://images.unsplash.com/photo-1517677208171-0bc6725a3e60?q=80&w=600&auto=format&fit=crop' }}" alt="{{ $service->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out" />
                    </div>
                    <div class="relative bg-white mx-5 -mt-16 p-7 rounded-[1.25rem] shadow-[0_15px_40px_rgb(0,0,0,0.06)] border border-slate-50 z-10 flex flex-col flex-1">
                        <div class="absolute -top-7 right-6 w-14 h-14 bg-orange-500 rounded-full flex items-center justify-center text-white border-4 border-white shadow-md transition-transform group-hover:-translate-y-1">
                            {!! getServiceIcon($service->name) !!}
                        </div>
                        <span class="text-orange-500 text-[10px] font-black uppercase tracking-widest mb-2 block">Service {{ $serviceLabels[$index] ?? 'Plus' }}</span>
                        <h3 class="text-xl font-black text-[#1a1c4b] mb-3 leading-tight">{{ $service->name }}</h3>
                        <p class="text-slate-500 text-xs leading-relaxed mb-6 line-clamp-3 flex-1">{{ $service->description ?? 'Premium care tailored for your garments.' }}</p>
                        
                        <a href="/service?id={{ $service->id }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-orange-500 bg-orange-50 hover:bg-orange-100 px-5 py-2.5 rounded-lg w-max transition-colors">
                            View Details <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
            
            <div class="text-center mt-4">
                <a href="/services" class="inline-flex items-center gap-2 text-[#1a1c4b] font-bold bg-white border-2 border-slate-200 hover:border-[#1a1c4b] px-8 py-3.5 rounded-xl transition-all shadow-sm">View All Services</a>
            </div>
        </div>
    </section>

</div>

<!-- Alpine Scripts for Geofencing & Animated Numbers -->
<script>
    document.addEventListener('alpine:init', () => {
        
        // Geofencing Booking Widget Logic
        Alpine.data('bookingWidget', () => ({
            pickupDate: '',
            pickupAddress: '',
            distanceKm: null,
            locating: false,
            locationError: '',
            maxRadiusKm: 8.0,
            shopLat: -1.4706,
            shopLng: 36.9660,
            userLat: null,
            userLng: null,

            get isOutOfZone() {
                return this.distanceKm !== null && this.distanceKm > this.maxRadiusKm;
            },

            detectLocation() {
                this.locating = true;
                this.locationError = '';
                if (!navigator.geolocation) {
                    this.locationError = 'Geolocation not supported.';
                    this.locating = false;
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.userLat = position.coords.latitude;
                        this.userLng = position.coords.longitude;
                        
                        // Haversine Distance Calculation
                        const R = 6371; 
                        const dLat = (this.userLat - this.shopLat) * (Math.PI/180);
                        const dLon = (this.userLng - this.shopLng) * (Math.PI/180);
                        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                                Math.cos(this.shopLat * (Math.PI/180)) * Math.cos(this.userLat * (Math.PI/180)) *
                                Math.sin(dLon/2) * Math.sin(dLon/2);
                        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                        
                        this.distanceKm = Number((R * c).toFixed(2));
                        this.locating = false;
                    },
                    (error) => {
                        this.locationError = 'Please enable location permissions.';
                        this.locating = false;
                    },
                    { enableHighAccuracy: true }
                );
            },

            submitOrder() {
                if (!this.userLat || this.distanceKm === null) return alert('Verify your location first.');
                if (this.isOutOfZone) return alert(`Outside delivery zone (${this.distanceKm}km away).`);
                window.location.href = `/customer/new-order?date=${this.pickupDate}&address=${encodeURIComponent(this.pickupAddress)}&lat=${this.userLat}&lng=${this.userLng}&dist=${this.distanceKm}`;
            }
        }));

        // Animated Number Logic
        Alpine.data('animatedNumber', (endValue, decimals = 0) => ({
            value: 0,
            end: endValue,
            init() {
                let observer = new IntersectionObserver((entries) => {
                    if(entries[0].isIntersecting) {
                        let startTimestamp = null;
                        const duration = 2000;
                        const step = (timestamp) => {
                            if (!startTimestamp) startTimestamp = timestamp;
                            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                            const easeProgress = progress * (2 - progress);
                            this.value = (easeProgress * this.end).toFixed(decimals);
                            if (progress < 1) window.requestAnimationFrame(step);
                        };
                        window.requestAnimationFrame(step);
                        observer.disconnect();
                    }
                }, { threshold: 0.1 });
                observer.observe(this.$el);
            }
        }));
    });
</script>

</x-layouts.app>