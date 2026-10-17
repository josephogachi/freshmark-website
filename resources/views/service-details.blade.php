<x-layouts.app title="{{ $service->name }} | FreshMark Dry Cleaners">

@php
    // Decode the JSON gallery column
    $gallery = [];
    if (!empty($service->gallery)) {
        $gallery = is_string($service->gallery) ? json_decode($service->gallery, true) : $service->gallery;
    }

    // Fetch related pricing rules directly from the database
    $pricingRules = collect([]);
    if (\Illuminate\Support\Facades\Schema::hasTable('pricing_rules')) {
        // Try the standard Laravel convention first (service_type_id)
        $pricingRules = \Illuminate\Support\Facades\DB::table('pricing_rules')
            ->where('service_type_id', $service->id)
            ->get();
            
        // Fallback just in case the foreign key is named service_id
        if ($pricingRules->isEmpty() && \Illuminate\Support\Facades\Schema::hasColumn('pricing_rules', 'service_id')) {
            $pricingRules = \Illuminate\Support\Facades\DB::table('pricing_rules')
                ->where('service_id', $service->id)
                ->get();
        }
    }

    // Determine if this is a home-visit service based on keywords
    $serviceNameLower = strtolower($service->name);
    $isHomeService = str_contains($serviceNameLower, 'sofa') || 
                     str_contains($serviceNameLower, 'carpet') || 
                     str_contains($serviceNameLower, 'upholstery');
    
    $ctaText = $isHomeService ? 'Schedule Service' : 'Schedule Pickup';
@endphp

<div class="w-full font-sans text-slate-800 bg-[#F4F5F7] min-h-screen pb-24">
      
    <!-- =========================================
         1. MINIMALIST HERO SECTION
    ========================================= -->
    <section class="bg-white border-b border-slate-200 pt-20 pb-12 md:pt-28 md:pb-16 relative overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-30"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <a href="/services" class="inline-flex items-center gap-2 text-xs font-semibold text-[#f97316] uppercase tracking-widest hover:text-[#ea580c] transition-colors mb-6">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <line x1="19" y1="12" x2="5" y2="12" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="12 19 5 12 12 5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Back to Catalog
            </a>
            <h1 class="text-3xl md:text-5xl font-semibold text-[#1A1C4B] tracking-tight mb-4">
                {{ $service->name }}
            </h1>
            <div class="flex flex-wrap items-center gap-4 text-sm font-medium text-slate-500">
                <span class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#f97316]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="12" cy="12" r="10" stroke-linecap="round" stroke-linejoin="round" />
                        <polyline points="12 6 12 12 16 14" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Standard Turnaround: {{ $service->turnaround_time ?? ($service->turnaround_hours ? $service->turnaround_hours . 'hr' : 'Varies') }}
                </span>
            </div>
        </div>
    </section>

    <!-- =========================================
         2. SPLIT CONTENT & PRICING
    ========================================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">
            
            <!-- LEFT: Service Information & Media -->
            <div class="lg:col-span-8 space-y-12">
                
                <!-- Main Cover Image -->
                <div class="aspect-[16/9] w-full rounded-sm overflow-hidden bg-slate-100 border border-slate-200 shadow-sm relative">
                    @if(!empty($service->image_url))
                        <img src="{{ $service->image_url }}" alt="{{ $service->name }}" class="w-full h-full object-cover" />
                    @else
                        <div class="absolute inset-0 flex items-center justify-center text-slate-300">
                            <svg class="w-16 h-16 opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z" stroke-linecap="round" stroke-linejoin="round" />
                                <line x1="7" y1="7" x2="7.01" y2="7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                    @endif
                </div>

                <!-- Description Section -->
                <div>
                    <h2 class="text-2xl font-semibold text-[#1A1C4B] tracking-tight mb-4">Overview</h2>
                    @if(!empty($service->description))
                        <p class="text-base text-slate-600 leading-relaxed mb-6 font-medium">
                            {{ $service->description }}
                        </p>
                    @endif
                    @if(!empty($service->long_description))
                        <div class="text-sm text-slate-500 space-y-4 whitespace-pre-wrap leading-relaxed font-normal">
                            {{ $service->long_description }}
                        </div>
                    @endif
                </div>

                <!-- Service Guarantee / Quality Markers -->
                <div class="bg-white border border-slate-200 p-6 rounded-sm shadow-sm">
                    <h3 class="text-sm font-semibold text-[#1A1C4B] mb-4 uppercase tracking-wider">The FreshMark Standard</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <p class="text-xs text-slate-500 leading-relaxed">Fabric-specific treatment protocols to ensure longevity and perfect finish.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <p class="text-xs text-slate-500 leading-relaxed">Eco-conscious cleaning solvents that are tough on stains but gentle on skin.</p>
                        </div>
                    </div>
                </div>

                <!-- Gallery Section -->
                @if(count($gallery) > 0)
                    <div>
                        <h2 class="text-2xl font-semibold text-[#1A1C4B] tracking-tight mb-6">Gallery</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            @foreach($gallery as $index => $imgUrl)
                                <div class="aspect-square rounded-sm overflow-hidden bg-slate-100 border border-slate-200 shadow-sm group">
                                    <img 
                                        src="{{ $imgUrl }}" 
                                        alt="{{ $service->name }} reference {{ $index + 1 }}" 
                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" 
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- RIGHT: Sticky Pricing Sidebar -->
            <div class="lg:col-span-4 lg:sticky lg:top-28">
                <div class="bg-white border border-slate-200 rounded-sm shadow-sm overflow-hidden">
                    
                    <div class="bg-slate-50/50 p-6 border-b border-slate-200">
                        <h3 class="text-lg font-semibold text-[#1A1C4B] flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#f97316]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z" stroke-linecap="round" stroke-linejoin="round" />
                                <line x1="7" y1="7" x2="7.01" y2="7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            Service Pricing
                        </h3>
                    </div>

                    <div class="p-6">
                        @if($pricingRules->count() > 0)
                            <div class="space-y-0">
                                @foreach($pricingRules as $rule)
                                    <div class="py-4 flex justify-between items-center {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800">{{ $rule->item_name }}</p>
                                            <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-widest mt-1">
                                                {{ str_replace('_', ' ', $rule->pricing_model) }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-base font-semibold text-[#1A1C4B]">
                                                KSh {{ number_format($rule->price) }}
                                            </p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8">
                                <p class="text-sm text-slate-500 font-medium leading-relaxed">
                                    Pricing varies based on item specifications.<br/>Contact us for a custom quote.
                                </p>
                            </div>
                        @endif

                        <div class="mt-8">
                            <a href="/login" class="w-full bg-[#f97316] hover:bg-[#ea580c] text-white font-semibold py-3.5 px-6 rounded-sm transition-colors shadow-sm flex items-center justify-center gap-2 text-sm">
                                {{ $ctaText }}
                                @if($isHomeService)
                                    <!-- Home Icon -->
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" stroke-linecap="round" stroke-linejoin="round" />
                                        <polyline points="9 22 9 12 15 12 15 22" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @else
                                    <!-- Truck Icon -->
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <rect x="1" y="3" width="15" height="13" stroke-linecap="round" stroke-linejoin="round" />
                                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" stroke-linecap="round" stroke-linejoin="round" />
                                        <circle cx="5.5" cy="18.5" r="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                        <circle cx="18.5" cy="18.5" r="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @endif
                            </a>
                            <p class="text-[10px] text-center text-slate-400 font-medium mt-3 uppercase tracking-wider">
                                Secure online booking
                            </p>
                        </div>
                    </div>
                    
                </div>
            </div>

        </div>
    </section>

</div>
</x-layouts.app>