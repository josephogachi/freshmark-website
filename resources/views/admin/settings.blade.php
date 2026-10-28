<x-layouts.admin title="Settings CMS | Admin">

@php
    $settings = [];
    try {
        $settings = \Illuminate\Support\Facades\DB::table('settings')->pluck('value', 'key')->toArray();
    } catch (\Throwable $e) {
        \Log::error('Admin settings load failed: ' . $e->getMessage());
        $settings = [];
    }

    $v = fn (string $key, string $default = '') => (array_key_exists($key, $settings) && $settings[$key] !== null) ? (string) $settings[$key] : $default;

    $iconPaths = [
        'settings'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        'layout'       => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
        'grid'         => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'image'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>',
        'camera'       => '<path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/>',
        'message'      => '<path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2v10z"/>',
        'link'         => '<path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>',
        'file'         => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'search'       => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>',
        'save'         => '<path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ];

    $icon = fn (string $name, string $class = 'w-4 h-4') =>
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$iconPaths[$name].'</svg>';

    $spinner = fn (string $class = 'w-4 h-4') =>
        '<svg class="animate-spin '.$class.'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    $tabs = [
        ['id' => 'general',    'label' => 'General & Branding',  'icon' => 'settings'],
        ['id' => 'hero',       'label' => 'Hero Section',        'icon' => 'layout'],
        ['id' => 'sections',   'label' => 'Homepage Sections',   'icon' => 'grid'],
        ['id' => 'faq',        'label' => 'FAQs',                'icon' => 'message'],
        ['id' => 'promotions', 'label' => 'Banners & Popups',    'icon' => 'image'],
        ['id' => 'seo',        'label' => 'SEO & Sharing',       'icon' => 'search'],
        ['id' => 'about',      'label' => 'About & Gallery',     'icon' => 'camera'],
        ['id' => 'whatsapp',   'label' => 'WhatsApp Templates',  'icon' => 'message'],
        ['id' => 'navigation', 'label' => 'Navigation & Links',  'icon' => 'link'],
        ['id' => 'documents',  'label' => 'Documents',           'icon' => 'file'],
    ];

    $inputClass = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all';
    $fileInputClass = 'text-sm file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 dark:file:bg-slate-700 dark:file:text-slate-300 dark:hover:file:bg-slate-600 text-slate-600 dark:text-slate-300 cursor-pointer transition-colors';
    $labelClass = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
    $labelClass3 = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3';
    $orClass = 'text-slate-400 text-xs font-semibold uppercase tracking-wider';
    $sectionHead = 'mb-5 pb-4 border-b border-slate-100 dark:border-slate-700/60';
    $h2Class = 'text-base font-semibold text-slate-900 dark:text-white';
    $h3Class = 'text-sm font-semibold text-slate-800 dark:text-slate-100';
    $pClass = 'text-sm text-slate-500 mt-1';
    $codeClass = 'bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-200 px-1.5 py-0.5 rounded-sm font-mono text-xs';
    $waBox = 'border border-slate-200 dark:border-slate-700 rounded-sm overflow-hidden focus-within:border-slate-400 focus-within:ring-1 focus-within:ring-slate-400 transition-all';
    $waHead = 'bg-slate-50 dark:bg-slate-900/50 px-4 py-2 border-b border-slate-200 dark:border-slate-700';
    $waText = 'w-full p-4 text-sm font-medium outline-none resize-none bg-white dark:bg-slate-900 dark:text-white';
    $cardClass = 'bg-slate-50/50 dark:bg-slate-900/20 p-5 rounded-sm border border-slate-200 dark:border-slate-700';

    // Text input. The placeholder shows the homepage default; empty = use default.
    $textField = function (string $name, string $label, string $placeholder = '') use ($v, $inputClass, $labelClass) {
        return '<div><label class="'.$labelClass.'">'.e($label).'</label>'
            .'<input name="'.e($name).'" value="'.e($v($name)).'" placeholder="'.e($placeholder).'" class="'.$inputClass.'"></div>';
    };

    $areaField = function (string $name, string $label, string $placeholder = '', int $rows = 3) use ($v, $inputClass, $labelClass) {
        return '<div><label class="'.$labelClass.'">'.e($label).'</label>'
            .'<textarea name="'.e($name).'" rows="'.$rows.'" placeholder="'.e($placeholder).'" class="'.$inputClass.'">'.e($v($name)).'</textarea></div>';
    };

    // Image upload (file OR url) with live preview
    $imgField = function (string $label, string $fileName, string $urlName, string $hint = '', string $accept = 'image/png,image/jpeg,image/webp,image/gif', string $previewClass = 'h-32 w-auto object-contain') use ($v, $inputClass, $fileInputClass, $labelClass3, $orClass) {
        return '<div data-img-field data-file="'.e($fileName).'" data-url="'.e($urlName).'">'
            .'<label class="'.$labelClass3.'">'.e($label).'</label>'
            .($hint ? '<p class="text-xs text-slate-500 -mt-2 mb-3">'.e($hint).'</p>' : '')
            .'<div class="flex flex-col sm:flex-row gap-4 sm:items-center">'
            .'<input type="file" name="'.e($fileName).'" accept="'.e($accept).'" class="'.$fileInputClass.'">'
            .'<span class="'.$orClass.'">OR</span>'
            .'<input name="'.e($urlName).'" value="'.e($v($urlName)).'" placeholder="Paste URL" class="flex-1 '.$inputClass.'">'
            .'</div>'
            .'<div data-img-preview class="hidden mt-4 p-3 bg-white dark:bg-slate-950 rounded-sm border border-slate-200 dark:border-slate-700 justify-center">'
            .'<img alt="Preview" class="'.$previewClass.' rounded-sm">'
            .'</div></div>';
    };

    // Defaults mirrored from the homepage (shown as placeholders)
    $statDefaults = [[2, 'Years in business'], [500, 'Customers served'], [900, 'Orders completed']];
    $stepDefaults = [
        ['Schedule', 'Pick a time and your address. Sign in to confirm and you are done in under a minute.'],
        ['We collect', 'Our rider comes to your door in Kitengela at the time you chose.'],
        ['We clean and press', 'Dry cleaning, washing and ironing by our team, tracked at every stage.'],
        ['Back at your door', 'We message you the moment it is ready. Collect with your barcode or have it delivered.'],
    ];
    $whyDefaults = [
        ['Tracked, not guessed', 'Every order moves through Received, Washing, Drying, Ironing and Ready. Follow it from your dashboard and get a message the moment it is ready.'],
        ['Pickup and delivery in Kitengela', 'We collect from customers within 8 km of Kitengela Town. Outside the zone? Drop your garments at our store and we handle the rest.'],
        ['Points that pay you back', 'Earn loyalty points on paid orders and redeem them once your balance reaches KES 200. Invite friends and earn bonus points when they join.'],
    ];
    $faqDefaults = [
        ['Do you offer laundry pickup and delivery in Kitengela?', 'Yes. We collect and deliver within 8 km of Kitengela Town. Schedule a pickup online, choose a time and address, and our rider comes to your door.'],
        ['Which laundry and dry cleaning services do you offer?', '(Leave blank to automatically list your current services.)'],
        ['How can I track my laundry?', 'Every order moves through Received, Washing, Drying, Ironing and Ready. Sign in to your dashboard to follow it, and we message you the moment it is ready.'],
        ['What if I live outside your pickup zone?', 'You are welcome to drop your garments at our store in Kitengela, and we will take care of the rest.'],
        ['How can I pay?', 'You can pay with M-Pesa, cash or card.'],
        ['Do you have a loyalty programme?', 'Yes. You earn loyalty points on paid orders and can redeem them once your balance reaches KES 200. You also earn bonus points when friends join with your referral code.'],
    ];
@endphp

<div class="w-full h-full pb-12 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">

    <div id="toastHost"></div>

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('settings', 'w-5 h-5 text-slate-500') !!}
                Settings CMS
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Manage the homepage, storefront details, promotions and automated communications. Empty fields use the homepage default.</p>
        </div>
        <button type="submit" form="cms-form" id="saveBtn"
            class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium text-sm py-2.5 px-6 rounded-sm transition-colors flex items-center justify-center gap-2 whitespace-nowrap min-w-[140px] disabled:opacity-70">
            <span id="saveIdle" class="flex items-center gap-2">{!! $icon('save', 'w-4 h-4') !!} Save Changes</span>
            <span id="saveBusy" class="hidden items-center gap-2">{!! $spinner('w-4 h-4') !!} Saving...</span>
        </button>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 flex flex-col min-h-[65vh]">

        {{-- Tabs --}}
        <div class="border-b border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/20 overflow-x-auto">
            <nav class="flex px-2" aria-label="Tabs">
                @foreach ($tabs as $tab)
                    <button type="button" data-tab="{{ $tab['id'] }}"
                        class="flex items-center gap-2 py-3.5 px-5 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap outline-none border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-300">
                        {!! $icon($tab['icon'], 'w-4 h-4') !!}
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </nav>
        </div>

        <div class="p-5 sm:p-6 flex-1">
            <form id="cms-form" enctype="multipart/form-data" novalidate>

                {{-- 1. GENERAL & BRANDING --}}
                <div data-panel="general" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">General Information</h2>
                        <p class="{{ $pClass }}">Business details used in the header, footer, contact area and search-engine data.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {!! $textField('business_name', 'Business Name', 'FreshMark Dry Cleaners') !!}
                        {!! $textField('business_reg_no', 'Business Reg / KRA PIN') !!}
                        {!! $textField('contact_phone', 'Public Contact Phone', '0729 998 509') !!}
                        {!! $textField('contact_email', 'Public Contact Email', 'info@freshmarkdrycleaners.co.ke') !!}
                    </div>

                    <div class="pt-5 border-t border-slate-100 dark:border-slate-700">
                        {!! $imgField('Logo Upload (File / URL)', 'logo_file', 'logo_url', '', 'image/png,image/jpeg,image/webp,image/gif', 'h-16 w-auto object-contain') !!}
                    </div>
                </div>

                {{-- 2. HERO SECTION --}}
                <div data-panel="hero" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Hero Text &amp; Buttons</h2>
                        <p class="{{ $pClass }}">The headline, description and buttons at the top of the homepage. The "Schedule" button text is reused in the other sections.</p>
                    </div>

                    {!! $textField('hero_eyebrow', 'Small Line Above Heading', 'Laundry & dry cleaning · Kitengela, Kenya') !!}

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {!! $textField('hero_heading_1', 'Main Heading Line 1 (dark text)', 'Laundry & dry cleaning') !!}
                        {!! $textField('hero_heading_2', 'Main Heading Line 2 (orange text)', 'in Kitengela.') !!}
                    </div>

                    {!! $areaField('hero_description', 'Hero Description Paragraph', 'Washing, dry cleaning and ironing collected from your door, cleaned with care and tracked at every stage until it is back with you.') !!}

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {!! $textField('hero_cta_primary_text', 'Primary Button Text (used on all "Schedule" buttons)', 'Schedule a pickup') !!}
                        {!! $textField('hero_cta_secondary_text', 'Secondary Button Text', 'View services') !!}
                    </div>

                    {!! $textField('pickup_title', 'Pickup Booking Card Title', 'Schedule a pickup in Kitengela') !!}

                    <div class="pt-6 border-t border-slate-100 dark:border-slate-700">
                        <div class="mb-5">
                            <h2 class="{{ $h2Class }}">Hero Photo Mosaic</h2>
                            <p class="{{ $pClass }}">Photos in the scrolling mosaic, in this order (up to 12). Your service photos and galleries are added automatically after these. Large photos are resized in your browser before upload.</p>
                        </div>

                        <div class="{{ $cardClass }} space-y-4">
                            <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                <input type="file" id="mosaicFiles" accept="image/png,image/jpeg,image/webp,image/gif" multiple class="{{ $fileInputClass }}">
                                <span class="{{ $orClass }}">OR</span>
                                <div class="flex flex-1 gap-2">
                                    <input id="mosaicUrl" placeholder="Paste image URL" class="flex-1 {{ $inputClass }}">
                                    <button type="button" id="mosaicUrlAdd" class="px-4 text-sm font-semibold bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white rounded-sm">Add</button>
                                </div>
                            </div>
                            <p id="mosaicCount" class="text-xs font-semibold text-slate-500 uppercase tracking-wider"></p>
                            <div id="mosaicGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4"></div>
                            <p id="mosaicEmpty" class="hidden text-sm text-slate-500">No custom photos yet. The homepage is using your service photos.</p>
                        </div>
                    </div>
                </div>

                {{-- 3. HOMEPAGE SECTIONS --}}
                <div data-panel="sections" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Homepage Sections</h2>
                        <p class="{{ $pClass }}">Text for each section below the hero. Service cards and their photos are managed on your Services admin page.</p>
                    </div>

                    {{-- Trust numbers --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">Trust Numbers</h3>
                        {!! $textField('trust_heading', 'Heading', 'Trusted by families and businesses in Kitengela') !!}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            @foreach ($statDefaults as $i => [$dv, $dl])
                                <div class="space-y-3">
                                    {!! $textField('stat_'.($i+1).'_value', 'Number '.($i+1).' (a "+" is added)', (string) $dv) !!}
                                    {!! $textField('stat_'.($i+1).'_label', 'Label '.($i+1), $dl) !!}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Services --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">Services Section</h3>
                        {!! $textField('services_eyebrow', 'Small Label Above Heading', 'What we clean') !!}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {!! $textField('services_heading_highlight', 'Heading, orange part', 'Laundry & dry cleaning') !!}
                            {!! $textField('services_heading_rest', 'Heading, rest of the line', 'services in Kitengela') !!}
                        </div>
                        {!! $areaField('services_description', 'Description', 'Everything you wear or sleep on, cleaned with care and returned to your door...', 2) !!}
                    </div>

                    {{-- How it works --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">How It Works</h3>
                        {!! $textField('how_eyebrow', 'Small Label Above Heading', 'How it works') !!}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {!! $textField('how_heading_1', 'Heading, first part', 'How FreshMark') !!}
                            {!! $textField('how_heading_2', 'Heading, orange italic part', 'works') !!}
                        </div>
                        {!! $areaField('how_description', 'Description', 'Four simple steps. You choose the time, we do the heavy lifting.', 2) !!}

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                            @foreach ($stepDefaults as $i => [$dt, $dd])
                                <div class="space-y-3 p-4 bg-white dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-sm">
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Step {{ $i + 1 }}</p>
                                    {!! $textField('step_'.($i+1).'_title', 'Title', $dt) !!}
                                    {!! $areaField('step_'.($i+1).'_text', 'Text', $dd, 2) !!}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Why --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">"Why FreshMark" Section</h3>
                        {!! $textField('why_eyebrow', 'Small Label Above Heading', 'Why FreshMark') !!}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {!! $textField('why_heading_1', 'Heading, first part', '3 reasons to choose') !!}
                            {!! $textField('why_heading_2', 'Heading, orange italic part', 'FreshMark') !!}
                        </div>
                        <div class="space-y-4 pt-2">
                            @foreach ($whyDefaults as $i => [$dt, $dd])
                                <div class="space-y-3 p-4 bg-white dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-sm">
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Reason {{ $i + 1 }}</p>
                                    {!! $textField('why_'.($i+1).'_title', 'Title', $dt) !!}
                                    {!! $areaField('why_'.($i+1).'_text', 'Text', $dd, 2) !!}
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-2">
                            {!! $imgField('Section Photo (File / URL)', 'why_image_file', 'why_image', 'Portrait photo (4:5) shown beside the reasons. If empty, one of your service photos is used.', 'image/png,image/jpeg,image/webp,image/gif', 'h-48 w-auto object-cover') !!}
                        </div>
                    </div>

                    {{-- Reviews --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">Customer Reviews Section</h3>
                        <p class="text-xs text-slate-500 -mt-3">The reviews themselves are real customer reviews (4 stars and above). This section only appears once there are some.</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {!! $textField('reviews_eyebrow', 'Small Label Above Heading', 'Customer words') !!}
                            {!! $textField('reviews_heading', 'Heading', 'What Kitengela says about us') !!}
                        </div>
                    </div>

                    {{-- Final CTA --}}
                    <div class="{{ $cardClass }} space-y-5">
                        <h3 class="{{ $h3Class }}">Bottom Call-to-Action Banner</h3>
                        {!! $textField('cta_badge', 'Small Line With Dot', 'Pickup & delivery in Kitengela') !!}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            {!! $textField('cta_heading_before', 'Heading, start', 'Fresh laundry is one') !!}
                            {!! $textField('cta_heading_highlight', 'Heading, orange word', 'pickup') !!}
                            {!! $textField('cta_heading_after', 'Heading, end', 'away.') !!}
                        </div>
                        {!! $textField('cta_support_text', 'Support Line Next To Phone & Email', 'Questions? Call or write to us.') !!}
                    </div>
                </div>

                {{-- 4. FAQS --}}
                <div data-panel="faq" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Frequently Asked Questions</h2>
                        <p class="{{ $pClass }}">Also used for Google's FAQ rich results. Empty fields keep the default question and answer.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        {!! $textField('faq_eyebrow', 'Small Label', 'FAQs') !!}
                        {!! $textField('faq_heading', 'Heading', 'Good to know') !!}
                    </div>
                    {!! $areaField('faq_description', 'Short Description', 'Common questions about laundry and dry cleaning in Kitengela.', 2) !!}

                    <div class="space-y-4">
                        @foreach ($faqDefaults as $i => [$dq, $da])
                            <div class="{{ $cardClass }} space-y-3">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 uppercase tracking-wider">Question {{ $i + 1 }}</p>
                                {!! $textField('faq_'.($i+1).'_q', 'Question', $dq) !!}
                                {!! $areaField('faq_'.($i+1).'_a', 'Answer', $da, 3) !!}
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 5. BANNERS & POPUPS --}}
                <div data-panel="promotions" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Promotional Square Popup</h2>
                        <p class="{{ $pClass }}">Appears once per visit, 60 seconds after the visitor arrives. Use a 1:1 square image (e.g., 500x500). It only shows when the status is Active and an image is set.</p>
                    </div>

                    <div class="space-y-5 {{ $cardClass }}">
                        <div>
                            <label class="{{ $labelClass }}">Popup Status</label>
                            <select name="promo_banner_type" class="{{ $inputClass }}">
                                @php $promoType = $v('promo_banner_type', 'none'); @endphp
                                <option value="none" @selected($promoType === 'none')>Disabled (Hidden)</option>
                                <option value="active" @selected($promoType === 'active')>Active (Display 60-Second Popup)</option>
                            </select>
                        </div>

                        {!! $imgField('Upload Square Graphic (PNG/JPG/GIF/WebP)', 'promo_banner_file', 'promo_banner_image', '', 'image/gif,image/png,image/jpeg,image/webp', 'w-48 h-48 object-cover') !!}

                        {!! $textField('promo_banner_link', 'Popup Click-Through Link', '/login') !!}
                    </div>
                </div>

                {{-- 6. SEO --}}
                <div data-panel="seo" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">SEO &amp; Social Sharing</h2>
                        <p class="{{ $pClass }}">What Google shows in search results and what appears when the homepage is shared on WhatsApp, Facebook or X.</p>
                    </div>

                    {!! $textField('meta_title', 'Page Title (about 60 characters)', 'Kitengela Laundry & Dry Cleaning | Pickup & Delivery | FreshMark') !!}
                    {!! $areaField('meta_description', 'Meta Description (about 155 characters)', 'FreshMark Dry Cleaners offers laundry, dry cleaning, ironing and duvet cleaning in Kitengela, with pickup and delivery to your door and live order tracking.', 3) !!}

                    <div class="pt-5 border-t border-slate-100 dark:border-slate-700">
                        {!! $imgField('Social Share Image (File / URL)', 'og_image_file', 'og_image', 'Landscape image, ideally 1200x630. If empty, the first hero photo is used.', 'image/png,image/jpeg,image/webp,image/gif', 'h-40 w-auto object-cover') !!}
                    </div>
                </div>

                {{-- 7. ABOUT & GALLERY --}}
                <div data-panel="about" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">About Us &amp; Image Gallery</h2>
                        <p class="{{ $pClass }}">For your About page: text and up to 4 images of your facility, team or equipment. (Not shown on the homepage.)</p>
                    </div>

                    {!! $textField('about_heading', 'About Heading') !!}
                    {!! $areaField('about_description', 'About Description', '', 4) !!}

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @foreach ([1, 2, 3, 4] as $num)
                            <div class="{{ $cardClass }}">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 mb-3 uppercase tracking-wider">Gallery Image {{ $num }}</p>
                                {!! $imgField('Upload / URL', 'about_gallery_file_'.$num, 'about_gallery_url_'.$num, '', 'image/png,image/jpeg,image/webp,image/gif', 'h-32 w-full object-cover') !!}
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 8. WHATSAPP TEMPLATES --}}
                <div data-panel="whatsapp" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Automated WhatsApp Messages</h2>
                        <p class="{{ $pClass }}">Use variables like <code class="{{ $codeClass }}">{name}</code>, <code class="{{ $codeClass }}">{order_number}</code>, and <code class="{{ $codeClass }}">{amount}</code> to personalize messages.</p>
                    </div>

                    <div class="space-y-5">
                        @foreach ([
                            ['wa_template_received', 'Order Received', 'Hello {name}, we have received your order {order_number}.'],
                            ['wa_template_ready', 'Ready for Collection', 'Hello {name}, your laundry {order_number} is ready! Amount due: KES {amount}.'],
                            ['wa_template_paid', 'Payment Received', 'Thank you {name}, we have received your payment of KES {amount} for order {order_number}.'],
                        ] as [$waKey, $waLabel, $waDefault])
                            <div class="{{ $waBox }}">
                                <div class="{{ $waHead }}">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300 uppercase tracking-wider">{{ $waLabel }}</label>
                                </div>
                                <textarea name="{{ $waKey }}" rows="2" class="{{ $waText }}">{{ $v($waKey, $waDefault) }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 9. NAVIGATION --}}
                <div data-panel="navigation" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Navigation &amp; External Links</h2>
                        <p class="{{ $pClass }}">Where your buttons and social media links send users. Social links also feed your search-engine business profile.</p>
                    </div>

                    <div class="space-y-5">
                        {!! $textField('nav_cta_link', 'Header Call-to-Action Link', '/dashboard') !!}
                        {!! $textField('social_facebook', 'Facebook Link', 'https://facebook.com/...') !!}
                        {!! $textField('social_instagram', 'Instagram Link', 'https://instagram.com/...') !!}
                        {!! $textField('social_tiktok', 'TikTok Link', 'https://tiktok.com/@...') !!}
                        {!! $textField('social_x', 'X / Twitter Link', 'https://x.com/...') !!}
                    </div>
                </div>

                {{-- 10. DOCUMENTS --}}
                <div data-panel="documents" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Downloadable Documents</h2>
                        <p class="{{ $pClass }}">Upload PDFs / documents for pricing and company profiles.</p>
                    </div>

                    <div class="space-y-4">
                        @foreach ([
                            ['company_profile', 'Company Profile (PDF)'],
                            ['terms_document', 'Terms and Conditions (PDF)'],
                        ] as [$docKey, $docLabel])
                            <div class="{{ $cardClass }}">
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-3">{{ $docLabel }}</label>
                                <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                    <input type="file" name="{{ $docKey }}_file" accept=".pdf,.doc,.docx" class="{{ $fileInputClass }}">
                                    <span class="{{ $orClass }}">OR</span>
                                    <input name="{{ $docKey }}_url" value="{{ $v($docKey.'_url') }}" placeholder="Paste Document URL" class="flex-1 {{ $inputClass }}">
                                </div>
                                <div data-doc-status="{{ $docKey }}_url" class="hidden mt-4 items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                    {!! $icon('check-circle', 'w-4 h-4') !!}
                                    <span>Currently active: <a href="#" target="_blank" rel="noreferrer" class="underline hover:text-emerald-700">View Document</a></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const API_BASE = @json(url('/api'));
    const STORAGE_BASE = @json(url('storage'));
    const ICON_PATHS = {!! \Illuminate\Support\Js::from($iconPaths) !!};
    const MOSAIC_MAX = 12;
    const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    let current = {!! \Illuminate\Support\Js::from($settings) !!};
    let saving = false;
    let toastTimer = null;
    const objectUrls = {};

    const $ = (id) => document.getElementById(id);
    const form = $('cms-form');

    const svg = (name, cls) =>
        `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${ICON_PATHS[name]}</svg>`;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // ---- Toast -----------------------------------------------------------
    function showToast(type, message) {
        const ok = type === 'success';
        const host = $('toastHost');
        clearTimeout(toastTimer);
        host.innerHTML = `
            <div class="fixed top-6 right-6 z-50 max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${ok
                ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
                : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'}">
                ${svg(ok ? 'check-circle' : 'alert-circle', 'w-5 h-5 shrink-0')}
                <p class="text-sm font-medium whitespace-pre-line">${esc(message)}</p>
            </div>`;
        toastTimer = setTimeout(() => { host.innerHTML = ''; }, 5000);
    }

    // ---- Tabs ------------------------------------------------------------
    const TAB_ON = ['border-slate-900', 'text-slate-900', 'dark:border-indigo-500', 'dark:text-white'];
    const TAB_OFF = ['border-transparent', 'text-slate-500', 'hover:text-slate-700', 'dark:text-slate-400', 'dark:hover:text-slate-300'];

    function setTab(id) {
        if (!document.querySelector(`[data-panel="${id}"]`)) id = 'general';
        document.querySelectorAll('[data-tab]').forEach(btn => {
            const on = btn.dataset.tab === id;
            TAB_ON.forEach(c => btn.classList.toggle(c, on));
            TAB_OFF.forEach(c => btn.classList.toggle(c, !on));
        });
        document.querySelectorAll('[data-panel]').forEach(p => {
            p.classList.toggle('hidden', p.dataset.panel !== id);
        });
        try { history.replaceState(null, '', '#' + id); } catch (_) {}
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-tab]');
        if (btn) setTab(btn.dataset.tab);
    });

    // ---- Helpers ---------------------------------------------------------
    const field = (name) => form.elements[name];
    const val = (name) => (field(name)?.value || '').trim();
    const fileOf = (name) => field(name)?.files?.[0] || null;

    function resolveSrc(v) {
        if (/^https?:\/\//i.test(v)) return v;
        if (v.startsWith('/')) return v;
        return STORAGE_BASE + '/' + v.replace(/^\/+/, '');
    }

    function fileUrl(key, file) {
        const cached = objectUrls[key];
        if (cached && cached.file === file) return cached.url;
        if (cached) URL.revokeObjectURL(cached.url);
        if (!file) { delete objectUrls[key]; return null; }
        const url = URL.createObjectURL(file);
        objectUrls[key] = { file, url };
        return url;
    }

    // Shrink big photos in the browser so many uploads fit within the server's post_max_size
    async function shrink(file) {
        try {
            if (!file || !file.type.startsWith('image/') || file.type === 'image/gif' || file.size < 900 * 1024) return file;
            const bmp = await createImageBitmap(file);
            const scale = Math.min(1, 1920 / Math.max(bmp.width, bmp.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bmp.width * scale);
            canvas.height = Math.round(bmp.height * scale);
            canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(r => canvas.toBlob(r, 'image/webp', 0.85));
            if (!blob || blob.size >= file.size) return file;
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' });
        } catch (_) {
            return file;
        }
    }

    // ---- Derived UI: image previews, doc links ---------------------------
    function refreshDerived() {
        document.querySelectorAll('[data-img-field]').forEach(box => {
            const fileName = box.dataset.file;
            const file = fileOf(fileName);
            const urlVal = val(box.dataset.url);
            const src = file ? fileUrl(fileName, file) : (fileUrl(fileName, null), urlVal ? resolveSrc(urlVal) : null);
            const wrap = box.querySelector('[data-img-preview]');
            const img = wrap.querySelector('img');

            wrap.classList.toggle('hidden', !src);
            wrap.classList.toggle('flex', !!src);
            if (src) { if (img.getAttribute('src') !== src) img.src = src; } else { img.removeAttribute('src'); }
        });

        document.querySelectorAll('[data-doc-status]').forEach(box => {
            const url = val(box.dataset.docStatus);
            const safe = /^(https?:\/\/|\/)/i.test(url);
            box.classList.toggle('hidden', !safe);
            box.classList.toggle('flex', safe);
            if (safe) box.querySelector('a').setAttribute('href', url);
        });
    }

    form.addEventListener('input', refreshDerived);
    form.addEventListener('change', refreshDerived);

    // ---- Hero mosaic manager ---------------------------------------------
    let mosaic = [];

    function parseMosaic(raw) {
        return String(raw || '').split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean)
            .map(url => ({ kind: 'u', url }));
    }

    function setMosaic(items) {
        mosaic.forEach(it => { if (it.kind === 'f') URL.revokeObjectURL(it.preview); });
        mosaic = items;
        renderMosaic();
    }

    function renderMosaic() {
        const grid = $('mosaicGrid');
        $('mosaicCount').textContent = `${mosaic.length} / ${MOSAIC_MAX} photos`;
        $('mosaicEmpty').classList.toggle('hidden', mosaic.length > 0);

        grid.innerHTML = mosaic.map((it, i) => {
            const src = it.kind === 'f' ? it.preview : resolveSrc(it.url);
            const btn = 'w-7 h-7 flex items-center justify-center rounded-sm bg-white/90 hover:bg-white text-slate-800 text-xs font-bold shadow disabled:opacity-40';
            return `
            <div class="relative group rounded-sm overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950">
                <img src="${esc(src)}" alt="Hero photo ${i + 1}" class="w-full h-32 object-cover">
                <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 text-[10px] font-semibold rounded-sm bg-slate-900/80 text-white">${i + 1}${it.kind === 'f' ? ' · new' : ''}</span>
                <div class="absolute top-1.5 right-1.5 flex gap-1">
                    <button type="button" data-m-act="left" data-i="${i}" class="${btn}" ${i === 0 ? 'disabled' : ''} title="Move earlier">&larr;</button>
                    <button type="button" data-m-act="right" data-i="${i}" class="${btn}" ${i === mosaic.length - 1 ? 'disabled' : ''} title="Move later">&rarr;</button>
                    <button type="button" data-m-act="del" data-i="${i}" class="${btn} text-red-600" title="Remove">&times;</button>
                </div>
            </div>`;
        }).join('');
    }

    $('mosaicGrid').addEventListener('click', (e) => {
        const b = e.target.closest('[data-m-act]');
        if (!b) return;
        const i = parseInt(b.dataset.i, 10);
        const act = b.dataset.mAct;
        if (act === 'del') {
            const [gone] = mosaic.splice(i, 1);
            if (gone && gone.kind === 'f') URL.revokeObjectURL(gone.preview);
        } else {
            const j = act === 'left' ? i - 1 : i + 1;
            if (j < 0 || j >= mosaic.length) return;
            [mosaic[i], mosaic[j]] = [mosaic[j], mosaic[i]];
        }
        renderMosaic();
    });

    $('mosaicFiles').addEventListener('change', async (e) => {
        const input = e.target;
        const picked = Array.from(input.files || []);
        input.value = '';
        let skipped = 0;

        for (const original of picked) {
            if (mosaic.length >= MOSAIC_MAX) { skipped++; continue; }
            if (!/^image\/(jpeg|png|webp|gif)$/i.test(original.type)) { skipped++; continue; }
            const file = await shrink(original);
            if (file.size > MAX_IMAGE_BYTES) { skipped++; continue; }
            mosaic.push({ kind: 'f', file, preview: URL.createObjectURL(file) });
        }

        renderMosaic();
        if (skipped) showToast('error', `${skipped} file(s) skipped (max ${MOSAIC_MAX} photos, JPG/PNG/WebP/GIF only, 5 MB each).`);
    });

    function addMosaicUrl() {
        const input = $('mosaicUrl');
        const url = input.value.trim();
        if (!url) return;
        const ok = !url.includes('..') && !/[\s,]/.test(url) &&
            /^(https?:\/\/\S+|\/storage\/settings\/[A-Za-z0-9._\/-]+)$/i.test(url);
        if (!ok) { showToast('error', 'Enter a valid http(s) image address.'); return; }
        if (mosaic.length >= MOSAIC_MAX) { showToast('error', `You can add up to ${MOSAIC_MAX} photos.`); return; }
        if (mosaic.some(it => it.kind === 'u' && it.url === url)) { input.value = ''; return; }
        mosaic.push({ kind: 'u', url });
        input.value = '';
        renderMosaic();
    }
    $('mosaicUrlAdd').addEventListener('click', addMosaicUrl);
    $('mosaicUrl').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addMosaicUrl(); } });

    // ---- API -------------------------------------------------------------
    function apiHeaders() {
        return {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        };
    }

    async function fetchSettings() {
        try {
            const res = await fetch(API_BASE + '/settings', { headers: apiHeaders(), credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            applySettings(data && typeof data === 'object' ? data : {});
        } catch (err) {
            console.error('Failed to fetch settings', err);
        }
    }

    function applySettings(data) {
        current = data;
        Array.from(form.elements).forEach(el => {
            if (!el.name) return;
            if (el.type === 'file') { el.value = ''; return; }
            // Keys that were cleared are deleted server-side, so reset those fields to empty too
            el.value = Object.prototype.hasOwnProperty.call(data, el.name) && data[el.name] !== null && data[el.name] !== undefined
                ? String(data[el.name]) : '';
        });
        setMosaic(parseMosaic(data.hero_mosaic_images));
        refreshDerived();
    }

    function setSaving(on) {
        saving = on;
        $('saveBtn').disabled = on;
        $('saveIdle').classList.toggle('hidden', on);
        $('saveBusy').classList.toggle('hidden', !on);
        $('saveBusy').classList.toggle('flex', on);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (saving) return;
        setSaving(true);

        try {
            const fd = new FormData();
            const named = new Set();

            for (const el of Array.from(form.elements)) {
                if (!el.name) continue;
                named.add(el.name);
                if (el.type === 'file') {
                    if (el.files[0]) {
                        const f = await shrink(el.files[0]);
                        fd.append(el.name, f, f.name);
                    }
                } else {
                    // Empty strings are sent on purpose so the backend knows the field was cleared
                    fd.append(el.name, el.value);
                }
            }

            // Keep stored settings that have no field on this page
            Object.keys(current).forEach(k => {
                if (named.has(k) || k === 'hero_mosaic_images') return;
                const v = current[k];
                fd.append(k, v === null || v === undefined || typeof v === 'object' ? '' : String(v));
            });

            // Hero mosaic: ordered manifest + new files
            let fileIndex = 0;
            const manifest = mosaic.map(it => {
                if (it.kind === 'u') return { u: it.url };
                fd.append('hero_mosaic_files[]', it.file, it.file.name);
                return { f: fileIndex++ };
            });
            fd.append('hero_mosaic_manifest', JSON.stringify(manifest));

            const res = await fetch(API_BASE + '/admin/settings', {
                method: 'POST',
                headers: apiHeaders(),
                body: fd,
                credentials: 'same-origin',
            });
            let data = null;
            const raw = await res.text();
            try { data = JSON.parse(raw); } catch (_) { data = raw ? { message: raw.replace(/<[^>]*>/g, ' ').trim().slice(0, 300) } : null; }

            if (!res.ok) {
                const err = new Error('HTTP ' + res.status);
                err.status = res.status;
                err.data = data;
                throw err;
            }

            showToast('success', 'CMS settings have been successfully updated.');
            await fetchSettings();
        } catch (err) {
            console.error('Failed to save settings:', err.data || err);
            let msg;
            if (err.status === 403) {
                msg = 'Access Denied: Your account role lacks permissions to save settings.';
            } else if (err.status === 413) {
                msg = err.data?.message || 'The upload is larger than the server allows. Try fewer or smaller photos.';
            } else if (err.status === 422) {
             msg = err.data?.errors
            ? 'Validation Error: ' + Object.values(err.data.errors).flat().join('\n')
            : 'Rejected by the server (422): ' + (err.data?.message || 'no details returned');
} else {
                msg = err.data?.message || 'A network or server error occurred while saving.';
            }
            showToast('error', msg);
        } finally {
            setSaving(false);
        }
    });

    // ---- Boot ------------------------------------------------------------
    setMosaic(parseMosaic(current.hero_mosaic_images));
    setTab((location.hash || '#general').slice(1));
    refreshDerived();
})();
</script>

</x-layouts.admin>