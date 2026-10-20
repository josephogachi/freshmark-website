<x-layouts.admin title="Settings CMS | Admin">

@php

    /*
     |--------------------------------------------------------------------------
     | Initial data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Assumes a key/value table: settings (key, value). Adjust if yours differs.
     */
    $settings = [];
    try {
        $settings = \Illuminate\Support\Facades\DB::table('settings')->pluck('value', 'key')->toArray();
    } catch (\Throwable $e) {
        \Log::error('Admin settings load failed: ' . $e->getMessage());
        $settings = [];
    }

    // Mirrors the React `settings.x ?? default` behaviour (null/missing -> default, '' stays '')
    $v = fn (string $key, string $default = '') => (array_key_exists($key, $settings) && $settings[$key] !== null) ? (string) $settings[$key] : $default;

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
    $iconPaths = [
        'settings'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        'layout'       => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
        'image'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/>',
        'camera'       => '<path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/>',
        'message'      => '<path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2v10z"/>',
        'link'         => '<path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>',
        'file'         => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'save'         => '<path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ];

    $icon = fn (string $name, string $class = 'w-4 h-4') =>
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$iconPaths[$name].'</svg>';

    $spinner = fn (string $class = 'w-4 h-4') =>
        '<svg class="animate-spin '.$class.'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    $tabs = [
        ['id' => 'general',    'label' => 'General & Branding',    'icon' => 'settings'],
        ['id' => 'landing',    'label' => 'Landing Page Content',  'icon' => 'layout'],
        ['id' => 'about',      'label' => 'About & Gallery',       'icon' => 'camera'],
        ['id' => 'promotions', 'label' => 'Banners & Popups',      'icon' => 'image'],
        ['id' => 'whatsapp',   'label' => 'WhatsApp Templates',    'icon' => 'message'],
        ['id' => 'navigation', 'label' => 'Navigation & Links',    'icon' => 'link'],
        ['id' => 'documents',  'label' => 'Documents',             'icon' => 'file'],
    ];

    $inputClass = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all';
    $fileInputClass = 'text-sm file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 dark:file:bg-slate-700 dark:file:text-slate-300 dark:hover:file:bg-slate-600 text-slate-600 dark:text-slate-300 cursor-pointer transition-colors';
    $labelClass = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
    $labelClass3 = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3';
    $orClass = 'text-slate-400 text-xs font-semibold uppercase tracking-wider';
    $sectionHead = 'mb-5 pb-4 border-b border-slate-100 dark:border-slate-700/60';
    $h2Class = 'text-base font-semibold text-slate-900 dark:text-white';
    $pClass = 'text-sm text-slate-500 mt-1';
    $codeClass = 'bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-200 px-1.5 py-0.5 rounded-sm font-mono text-xs';
    $waBox = 'border border-slate-200 dark:border-slate-700 rounded-sm overflow-hidden focus-within:border-slate-400 focus-within:ring-1 focus-within:ring-slate-400 transition-all';
    $waHead = 'bg-slate-50 dark:bg-slate-900/50 px-4 py-2 border-b border-slate-200 dark:border-slate-700';
    $waText = 'w-full p-4 text-sm font-medium outline-none resize-none bg-white dark:bg-slate-900 dark:text-white';
@endphp

<div class="w-full h-full pb-12 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen">

    {{-- Toast host (unified notification toast) --}}
    <div id="toastHost"></div>

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('settings', 'w-5 h-5 text-slate-500') !!}
                Settings CMS
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Manage storefront details, promotions, and automated communications.</p>
        </div>
        <button type="submit" form="cms-form" id="saveBtn"
            class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium text-sm py-2.5 px-6 rounded-sm transition-colors flex items-center justify-center gap-2 whitespace-nowrap min-w-[140px] disabled:opacity-70">
            <span id="saveIdle" class="flex items-center gap-2">{!! $icon('save', 'w-4 h-4') !!} Save Changes</span>
            <span id="saveBusy" class="hidden items-center gap-2">{!! $spinner('w-4 h-4') !!} Saving...</span>
        </button>
    </div>

    {{-- Main Content Card --}}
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

        {{-- Tab bodies (all rendered so every field is part of the one form) --}}
        <div class="p-5 sm:p-6 flex-1">
            <form id="cms-form" enctype="multipart/form-data" novalidate>

                {{-- 1. GENERAL & BRANDING --}}
                <div data-panel="general" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">General Information</h2>
                        <p class="{{ $pClass }}">Your public-facing business details.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $labelClass }}">Business Name</label>
                            <input name="business_name" value="{{ $v('business_name') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Business Reg / KRA PIN</label>
                            <input name="business_reg_no" value="{{ $v('business_reg_no') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Public Contact Phone</label>
                            <input name="contact_phone" value="{{ $v('contact_phone') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Public Contact Email</label>
                            <input name="contact_email" value="{{ $v('contact_email') }}" class="{{ $inputClass }}">
                        </div>
                    </div>

                    <div class="pt-5 border-t border-slate-100 dark:border-slate-700">
                        <label class="{{ $labelClass3 }}">Logo Upload (File / URL)</label>
                        <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                            <input type="file" name="logo_file" accept="image/*" class="{{ $fileInputClass }}">
                            <span class="{{ $orClass }}">OR</span>
                            <input name="logo_url" value="{{ $v('logo_url') }}" placeholder="Paste Image URL" class="flex-1 {{ $inputClass }}">
                        </div>
                    </div>
                </div>

                {{-- 2. LANDING PAGE CONTENT --}}
                <div data-panel="landing" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div>
                        <div class="{{ $sectionHead }}">
                            <h2 class="{{ $h2Class }}">Hero Typography</h2>
                            <p class="{{ $pClass }}">Manage the main headings and description on the landing page. Both headings are optional (use either or both). Delete text to leave blank.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                            <div>
                                <label class="{{ $labelClass }}">Main Heading Line 1 (Dark Text - Optional)</label>
                                <input name="hero_heading_1" value="{{ $v('hero_heading_1') }}" placeholder="e.g. Versatile App For" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="{{ $labelClass }}">Main Heading Line 2 (Highlighted Text - Optional)</label>
                                <input name="hero_heading_2" value="{{ $v('hero_heading_2') }}" placeholder="e.g. Smart Laundry" class="{{ $inputClass }}">
                            </div>
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">Hero Description Paragraph</label>
                            <textarea name="hero_description" rows="3" placeholder="A short description under the headline..." class="{{ $inputClass }}">{{ $v('hero_description') }}</textarea>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-100 dark:border-slate-700">
                        <div class="mb-5">
                            <h2 class="{{ $h2Class }}">Delivery Infographic Media</h2>
                            <p class="{{ $pClass }}">Upload an animated GIF or image for the motorbike delivery section.</p>
                        </div>
                        <div>
                            <label class="{{ $labelClass3 }}">Upload Delivery Graphic (GIF / PNG)</label>
                            <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                <input type="file" name="delivery_gif_file" accept="image/gif,image/png,image/jpeg,image/webp" class="{{ $fileInputClass }}">
                                <span class="{{ $orClass }}">OR</span>
                                <input name="delivery_gif" value="{{ $v('delivery_gif') }}" placeholder="Paste Image/GIF URL" class="flex-1 {{ $inputClass }}">
                            </div>
                        </div>

                        <div id="deliveryPreviewWrap" class="hidden mt-5 p-4 bg-slate-50 dark:bg-slate-900/40 rounded-sm border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Delivery Graphic Preview:</p>
                            <div class="overflow-hidden rounded-sm bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex justify-center p-3">
                                <img id="deliveryPreviewImg" src="" alt="Delivery Graphic Preview" class="h-32 w-auto object-contain">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. ABOUT & GALLERY --}}
                <div data-panel="about" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">About Us &amp; Image Gallery</h2>
                        <p class="{{ $pClass }}">Upload up to 4 images to showcase your facility, team, or high-end equipment.</p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @foreach ([1, 2, 3, 4] as $num)
                            <div class="bg-slate-50/50 dark:bg-slate-900/20 p-5 rounded-sm border border-slate-200 dark:border-slate-700">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-3 uppercase tracking-wider">Gallery Image {{ $num }}</label>

                                <div class="flex flex-col gap-3">
                                    <input type="file" name="about_gallery_file_{{ $num }}" accept="image/*" class="{{ $fileInputClass }}">
                                    <div class="relative flex py-2 items-center">
                                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                                        <span class="flex-shrink-0 mx-4 text-slate-400 text-[10px] font-semibold uppercase tracking-wider">OR PASTE URL</span>
                                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                                    </div>
                                    <input name="about_gallery_url_{{ $num }}" value="{{ $v('about_gallery_url_'.$num) }}" placeholder="https://..." class="{{ $inputClass }}">
                                </div>

                                <div data-gallery-flag="{{ $num }}" class="hidden mt-4 items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 p-2 rounded-sm border border-emerald-100 dark:border-emerald-800">
                                    {!! $icon('check-circle', 'w-4 h-4') !!}
                                    <span>Image registered in database.</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4. BANNERS & POPUPS --}}
                <div data-panel="promotions" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Promotional Square Popup</h2>
                        <p class="{{ $pClass }}">This popup triggers automatically after exactly 1 minute. Ensure the image is a 1:1 Square (e.g., 500x500 pixels).</p>
                    </div>

                    <div class="space-y-5 bg-slate-50/50 dark:bg-slate-900/20 p-5 rounded-sm border border-slate-200 dark:border-slate-700">
                        <div>
                            <label class="{{ $labelClass }}">Popup Status</label>
                            <select name="promo_banner_type" class="{{ $inputClass }}">
                                @php $promoType = $v('promo_banner_type', 'none'); @endphp
                                <option value="none" @selected($promoType === 'none')>Disabled (Hidden)</option>
                                <option value="active" @selected($promoType === 'active')>Active (Display 1-Minute Popup)</option>
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelClass3 }}">Upload Square Graphic (500x500 PNG/JPG/GIF)</label>
                            <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                <input type="file" name="promo_banner_file" accept="image/svg+xml,image/gif,image/png,image/jpeg" class="{{ $fileInputClass }}">
                                <span class="{{ $orClass }}">OR</span>
                                <input name="promo_banner_image" value="{{ $v('promo_banner_image') }}" placeholder="Paste Image URL" class="flex-1 {{ $inputClass }}">
                            </div>
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">Popup Click-Through Link (Where clicking the ad directs users)</label>
                            <input name="promo_banner_link" value="{{ $v('promo_banner_link', '/dashboard') }}" placeholder="e.g. /dashboard or /services" class="{{ $inputClass }}">
                        </div>

                        <div id="promoPreviewWrap" class="hidden mt-5 p-4 bg-white dark:bg-slate-900 rounded-sm border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Popup Preview (Square Ratio check):</p>
                            <div class="overflow-hidden rounded-sm bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 flex justify-center p-3">
                                <img id="promoPreviewImg" src="" alt="Banner Preview" class="w-48 h-48 object-cover border border-slate-200 dark:border-slate-700 shadow-sm rounded-sm">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. WHATSAPP TEMPLATES --}}
                <div data-panel="whatsapp" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Automated WhatsApp Messages</h2>
                        <p class="{{ $pClass }}">Use variables like <code class="{{ $codeClass }}">{name}</code>, <code class="{{ $codeClass }}">{order_number}</code>, and <code class="{{ $codeClass }}">{amount}</code> to dynamically personalize messages.</p>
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

                {{-- 6. NAVIGATION --}}
                <div data-panel="navigation" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Navigation &amp; External Links</h2>
                        <p class="{{ $pClass }}">Configure where your buttons and social media links redirect users.</p>
                    </div>

                    <div class="space-y-5">
                        <div>
                            <label class="{{ $labelClass }}">Header Call-to-Action Link</label>
                            <input name="nav_cta_link" value="{{ $v('nav_cta_link', '/dashboard') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Footer Facebook Link</label>
                            <input name="social_facebook" value="{{ $v('social_facebook') }}" placeholder="https://facebook.com/..." class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Footer Instagram Link</label>
                            <input name="social_instagram" value="{{ $v('social_instagram') }}" placeholder="https://instagram.com/..." class="{{ $inputClass }}">
                        </div>
                    </div>
                </div>

                {{-- 7. DOCUMENTS --}}
                <div data-panel="documents" class="hidden space-y-6 animate-in fade-in duration-200">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $h2Class }}">Downloadable Documents</h2>
                        <p class="{{ $pClass }}">Upload PDFs/Documents for pricing and company profiles.</p>
                    </div>

                    <div class="space-y-4">
                        @foreach ([
                            ['company_profile', 'Company Profile (PDF)'],
                            ['terms_document', 'Terms and Conditions (PDF)'],
                        ] as [$docKey, $docLabel])
                            <div class="bg-slate-50/50 dark:bg-slate-900/20 p-5 rounded-sm border border-slate-200 dark:border-slate-700">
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
    // ---- Config -----------------------------------------------------------
    // Original client used '/settings' (read) and '/admin/settings' (save) on the API base.
    const API_BASE = @json(url('/api'));
    const STORAGE_BASE = @json(url('storage'));
    const ICON_PATHS = {!! \Illuminate\Support\Js::from($iconPaths) !!};

    let current = {!! \Illuminate\Support\Js::from($settings) !!};   // last known server state (for keys without a form field)
    let saving = false;
    let toastTimer = null;
    const objectUrls = {};                         // { key: { file, url } }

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
        toastTimer = setTimeout(() => { host.innerHTML = ''; }, 4000);
    }

    // ---- Tabs ------------------------------------------------------------
    const TAB_ON = ['border-slate-900', 'text-slate-900', 'dark:border-indigo-500', 'dark:text-white'];
    const TAB_OFF = ['border-transparent', 'text-slate-500', 'hover:text-slate-700', 'dark:text-slate-400', 'dark:hover:text-slate-300'];

    function setTab(id) {
        document.querySelectorAll('[data-tab]').forEach(btn => {
            const on = btn.dataset.tab === id;
            TAB_ON.forEach(c => btn.classList.toggle(c, on));
            TAB_OFF.forEach(c => btn.classList.toggle(c, !on));
        });
        document.querySelectorAll('[data-panel]').forEach(p => {
            p.classList.toggle('hidden', p.dataset.panel !== id);
        });
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-tab]');
        if (btn) setTab(btn.dataset.tab);
    });

    // ---- Derived UI: previews, "registered" flags, doc links --------------
    const field = (name) => form.elements[name];
    const val = (name) => (field(name)?.value || '').trim();
    const fileOf = (name) => field(name)?.files?.[0] || null;

    function resolveSrc(v) {
        if (/^https?:\/\//i.test(v)) return v;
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

    function updatePreview(key, fileName, urlName, wrapId, imgId) {
        const file = fileOf(fileName);
        const urlVal = val(urlName);
        const src = file ? fileUrl(key, file) : (fileUrl(key, null), urlVal ? resolveSrc(urlVal) : null);
        const wrap = $(wrapId);
        wrap.classList.toggle('hidden', !src);
        if (src) $(imgId).src = src; else $(imgId).removeAttribute('src');
    }

    function refreshDerived() {
        updatePreview('promo', 'promo_banner_file', 'promo_banner_image', 'promoPreviewWrap', 'promoPreviewImg');
        updatePreview('delivery', 'delivery_gif_file', 'delivery_gif', 'deliveryPreviewWrap', 'deliveryPreviewImg');

        [1, 2, 3, 4].forEach(n => {
            const on = !!(val('about_gallery_url_' + n) || fileOf('about_gallery_file_' + n));
            const flag = document.querySelector(`[data-gallery-flag="${n}"]`);
            flag.classList.toggle('hidden', !on);
            flag.classList.toggle('flex', on);
        });

        document.querySelectorAll('[data-doc-status]').forEach(box => {
            const url = val(box.dataset.docStatus);
            const safe = /^(https?:\/\/|\/)/i.test(url);   // never render javascript: etc. as a link
            box.classList.toggle('hidden', !safe);
            box.classList.toggle('flex', safe);
            if (safe) box.querySelector('a').setAttribute('href', url);
        });
    }

    form.addEventListener('input', refreshDerived);
    form.addEventListener('change', refreshDerived);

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

    // Push fresh DB values back into the fields (e.g. uploaded file paths become URLs)
    function applySettings(data) {
        current = data;
        Array.from(form.elements).forEach(el => {
            if (!el.name) return;
            if (el.type === 'file') { el.value = ''; return; }
            if (Object.prototype.hasOwnProperty.call(data, el.name)) {
                el.value = data[el.name] === null || data[el.name] === undefined ? '' : String(data[el.name]);
            }
        });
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

            Array.from(form.elements).forEach(el => {
                if (!el.name) return;
                named.add(el.name);
                if (el.type === 'file') {
                    if (el.files[0]) fd.append(el.name, el.files[0]);
                } else {
                    // Empty strings are sent on purpose so the backend knows the field was cleared
                    fd.append(el.name, el.value);
                }
            });

            // Keep any stored settings that have no field on this page (parity with the React client)
            Object.keys(current).forEach(k => {
                if (named.has(k)) return;
                const v = current[k];
                fd.append(k, v === null || v === undefined || typeof v === 'object' ? '' : String(v));
            });

            const res = await fetch(API_BASE + '/admin/settings', {
                method: 'POST',
                headers: apiHeaders(),
                body: fd,
                credentials: 'same-origin',
            });
            let data = null;
            try { data = await res.json(); } catch (_) { /* non-JSON */ }

            if (!res.ok) {
                const err = new Error('HTTP ' + res.status);
                err.status = res.status;
                err.data = data;
                throw err;
            }

            showToast('success', 'CMS settings have been successfully updated.');
            await fetchSettings();   // refresh UI with fresh database data
        } catch (err) {
            console.error('Failed to save settings:', err.data || err);
            let msg;
            if (err.status === 403) {
                msg = 'Access Denied: Your account role lacks permissions to save settings.';
            } else if (err.status === 422 && err.data?.errors) {
                msg = 'Validation Error: ' + Object.values(err.data.errors).flat().join('\n');
            } else {
                msg = err.data?.message || 'A network or server error occurred while saving.';
            }
            showToast('error', msg);
        } finally {
            setSaving(false);
        }
    });

    // ---- Boot (data already rendered server-side) ------------------------
    setTab('general');
    refreshDerived();
})();
</script>

</x-layouts.admin>