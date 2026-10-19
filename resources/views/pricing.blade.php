<x-layouts.app title="Transparent Pricing | FreshMark Dry Cleaners">

@php
    // Fetch active services and their associated pricing rules directly on the server
    $services = \Illuminate\Support\Facades\DB::table('service_types')->get();
    
    foreach($services as $service) {
        // Handle potential schema variations for foreign keys
        $service->pricing_rules = \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_type_id') 
            ? \Illuminate\Support\Facades\DB::table('pricing_rules')->where('service_type_id', $service->id)->get()
            : \Illuminate\Support\Facades\DB::table('pricing_rules')->where('service_id', $service->id)->get();
    }

    // PHP equivalent for formatting the pricing model string
    if (!function_exists('formatModel')) {
        function formatModel($model) {
            return ucwords(str_replace('_', ' ', $model));
        }
    }
@endphp

<div class="w-full font-sans text-slate-800 bg-slate-50 min-h-screen pb-24 overflow-hidden">
    
    <!-- =========================================
         1. CREATIVE ABSTRACT HERO SECTION
    ========================================= -->
    <section class="relative bg-[#1a1c4b] pt-28 pb-48 overflow-hidden">
        <!-- Abstract Glowing Orbs -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-indigo-600/30 rounded-full blur-[100px]"></div>
        <div class="absolute top-10 -right-20 w-[500px] h-[500px] bg-[#ffd500]/10 rounded-full blur-[120px]"></div>
        
        <!-- Dot Matrix Overlay -->
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(white 2px, transparent 2px); background-size: 30px 30px;"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 text-center">
            <div class="flex items-center justify-center gap-4 mb-6">
                <div class="h-px w-12 bg-white/20"></div>
                <p class="text-[#ffd500] font-black uppercase tracking-[0.2em] text-xs">Clear & Transparent</p>
                <div class="h-px w-12 bg-white/20"></div>
            </div>
            
            <h1 class="text-5xl md:text-6xl lg:text-7xl font-black text-white tracking-tight leading-[1.1] mb-6 drop-shadow-lg">
                Pricing That Makes <br class="hidden sm:block" />
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#ffd500] to-yellow-200">Perfect Sense</span>
            </h1>
            <p class="text-indigo-100/80 max-w-2xl mx-auto text-lg md:text-xl font-medium">
                No hidden fees. Premium laundry and dry cleaning services at competitive rates, perfectly tailored for your lifestyle.
            </p>
        </div>
    </section>

    <!-- =========================================
         2. FLOATING PRICING TABLES
    ========================================= -->
    <section class="relative z-20 max-w-5xl mx-auto px-4 sm:px-6 -mt-32 space-y-12">
        
        @if($services->isEmpty())
            <div class="bg-white rounded-[2rem] shadow-xl p-16 text-center border border-slate-100">
                <p class="text-slate-500 font-medium text-lg">Our pricing list is currently being updated. Please check back shortly!</p>
            </div>
        @else
            @foreach($services as $service)
                <div class="bg-white rounded-[2rem] shadow-[0_10px_40px_rgb(0,0,0,0.08)] border border-slate-100 overflow-hidden transform transition-all duration-300 hover:shadow-[0_20px_60px_rgb(26,28,75,0.12)]">
                    
                    <!-- Card Header -->
                    <div class="bg-white border-b border-slate-100 p-8 md:p-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50 rounded-full blur-3xl -mr-10 -mt-10"></div>
                        <div class="relative z-10">
                            <h2 class="text-3xl font-black text-[#1a1c4b] tracking-tight">{{ $service->name }}</h2>
                            @if($service->description)
                                <p class="text-slate-500 text-sm mt-2 font-medium max-w-lg">{{ $service->description }}</p>
                            @endif
                        </div>
                        <div class="relative z-10 shrink-0 bg-indigo-50/80 border border-indigo-100 text-indigo-700 px-4 py-2 rounded-xl flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Turnaround</p>
                                <p class="text-sm font-black leading-none">{{ $service->turnaround_hours }} Hours</p>
                            </div>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="overflow-x-auto">
                        @if($service->pricing_rules && $service->pricing_rules->isNotEmpty())
                            <table class="w-full text-left border-collapse min-w-[600px]">
                                <thead>
                                    <tr class="bg-slate-50/50 text-slate-400 text-xs uppercase tracking-widest font-bold">
                                        <th class="px-8 py-5 border-b border-slate-100 w-1/2">Garment / Item</th>
                                        <th class="px-8 py-5 border-b border-slate-100 w-1/4">Pricing Model</th>
                                        <th class="px-8 py-5 border-b border-slate-100 text-right w-1/4">Price</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($service->pricing_rules as $rule)
                                        <tr class="hover:bg-indigo-50/30 transition-colors group">
                                            <td class="px-8 py-5 text-base font-bold text-slate-800 group-hover:text-[#1a1c4b] transition-colors">
                                                {{ $rule->item_name }}
                                            </td>
                                            <td class="px-8 py-5 text-sm">
                                                <span class="text-[11px] font-bold text-slate-500 bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg whitespace-nowrap tracking-wide">
                                                    {{ formatModel($rule->pricing_model) }}
                                                </span>
                                            </td>
                                            <td class="px-8 py-5 text-right">
                                                <span class="text-sm font-bold text-slate-400 mr-1">KES</span>
                                                <span class="text-xl font-black text-[#1a1c4b] tabular-nums">
                                                    {{ number_format($rule->price) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="p-12 text-center text-sm text-slate-400 font-medium bg-slate-50/50">
                                Detailed pricing for this service will be available soon.
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </section>

    <!-- =========================================
         3. CREATIVE "WHY CHOOSE US" SECTION
    ========================================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-32 mb-20">
        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-black text-[#1a1c4b]">The Premium Standard</h2>
            <p class="text-slate-500 mt-4 max-w-2xl mx-auto">More than just cleaning. We deliver an experience designed around the longevity of your garments and the convenience of your schedule.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- Feature 1 -->
            <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 mb-6">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 2.25c-5.385 4.362-8.25 8.986-8.25 13.25a8.25 8.25 0 0016.5 0c0-4.264-2.865-8.888-8.25-13.25z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#1a1c4b] mb-3">Eco-Friendly Care</h3>
                <p class="text-sm text-slate-500 leading-relaxed">We use non-toxic, biodegradable solvents that are tough on stains but gentle on the planet and your skin.</p>
            </div>
            
            <!-- Feature 2 -->
            <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 mb-6">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#1a1c4b] mb-3">Expert Handling</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Every garment is inspected, treated, and hand-finished by professionals trained in delicate fabric care.</p>
            </div>

            <!-- Feature 3 -->
            <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 mb-6">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 14h.01M12 14h.01M16 14h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#1a1c4b] mb-3">Doorstep Pickup</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Skip the traffic. We collect your laundry directly from your home or office and deliver it back perfectly packaged.</p>
            </div>

            <!-- Feature 4 -->
            <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600 mb-6">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#1a1c4b] mb-3">Live Order Tracking</h3>
                <p class="text-sm text-slate-500 leading-relaxed">Track your garments through every stage of the cleaning process directly from your personalized dashboard.</p>
            </div>
        </div>
    </section>

    <!-- =========================================
         4. BOTTOM CTA
    ========================================= -->
    <section class="max-w-4xl mx-auto px-4 text-center mt-12">
        <div class="bg-[#1a1c4b] rounded-3xl p-12 md:p-16 relative overflow-hidden shadow-2xl">
            <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute bottom-0 left-0 w-64 h-64 bg-[#ffd500]/10 rounded-full blur-3xl"></div>
            
            <div class="relative z-10">
                <h3 class="text-3xl font-black text-white mb-4">Ready to experience the best?</h3>
                <p class="text-indigo-100 mb-8 max-w-lg mx-auto">Schedule a pickup today and let our experts handle the rest.</p>
                <a href="/customer/orders/new" class="inline-block bg-[#ffd500] hover:bg-yellow-400 text-[#1a1c4b] font-black py-4 px-10 rounded-xl shadow-lg transition-transform hover:-translate-y-1">
                    Schedule a Pickup
                </a>
            </div>
        </div>
    </section>

</div>

</x-layouts.app>