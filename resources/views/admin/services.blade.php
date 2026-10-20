<x-layouts.app title="Services & Pricing Catalog | Admin">

@php

    /*
     |--------------------------------------------------------------------------
     | Initial data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Assumes tables: service_types (id, name, description, long_description,
     | image_url|image_path, gallery[json], turnaround_time) and
     | pricing_rules (id, service_type_id, item_name, pricing_model, price).
     | Adjust names below if your schema differs.
     */
    $resolveUrl = function ($path) {
        if (!$path) return null;
        return preg_match('#^(https?:)?//#', $path) ? $path : asset('storage/' . ltrim($path, '/'));
    };

    $services = [];
    try {
        $rulesByService = \Illuminate\Support\Facades\DB::table('pricing_rules')->orderBy('id')->get()->groupBy('service_type_id');

        $services = \Illuminate\Support\Facades\DB::table('service_types')->orderBy('id')->get()->map(function ($s) use ($rulesByService, $resolveUrl) {
            $gallery = $s->gallery ?? [];
            if (is_string($gallery)) $gallery = json_decode($gallery, true) ?: [];

            return [
                'id'               => (int) $s->id,
                'name'             => $s->name,
                'description'      => $s->description ?? '',
                'long_description' => $s->long_description ?? '',
                'image_url'        => $resolveUrl($s->image_url ?? $s->image_path ?? null),
                'gallery'          => array_values(array_filter(array_map($resolveUrl, (array) $gallery))),
                'turnaround_time'  => $s->turnaround_time ?? '',
                'pricing_rules'    => ($rulesByService[$s->id] ?? collect())->map(fn ($r) => [
                    'id'            => (int) $r->id,
                    'item_name'     => $r->item_name,
                    'pricing_model' => $r->pricing_model,
                    'price'         => $r->price,
                ])->values()->all(),
            ];
        })->values()->all();
    } catch (\Throwable $e) {
        \Log::error('Admin services load failed: ' . $e->getMessage());
        $services = [];
    }

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
    $iconPaths = [
        'layers'       => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'plus'         => '<path d="M12 5v14M5 12h14"/>',
        'upload'       => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'image'        => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'edit'         => '<path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'copy'         => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>',
        'trash'        => '<path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>',
        'x'            => '<path d="M18 6L6 18M6 6l12 12"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    ];

    $icon = fn (string $name, string $class = 'w-4 h-4') =>
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$iconPaths[$name].'</svg>';

    $spinner = fn (string $class = 'w-4 h-4') =>
        '<svg class="animate-spin '.$class.'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

    $inputClass = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all';
    $labelClass = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
    $fileClass  = 'block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-700 file:text-slate-700 dark:file:text-slate-200 cursor-pointer border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 rounded-sm p-2';
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-24 font-sans">

    {{-- Toast host (unified notification toast) --}}
    <div id="toastHost"></div>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('layers', 'w-5 h-5 text-slate-500') !!}
                Services &amp; Pricing Catalog
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Configure service offerings, galleries, turnaround times, and billing rules.</p>
        </div>
        <div class="flex items-center gap-3 w-full sm:w-auto">
            <div class="bg-slate-50 dark:bg-slate-900 px-4 py-2 rounded-sm border border-slate-200 dark:border-slate-700 text-center">
                <span id="statServices" class="text-base font-semibold text-slate-900 dark:text-white tabular-nums">0</span>
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block">Services</span>
            </div>
            <div class="bg-slate-50 dark:bg-slate-900 px-4 py-2 rounded-sm border border-slate-200 dark:border-slate-700 text-center">
                <span id="statRules" class="text-base font-semibold text-slate-900 dark:text-white tabular-nums">0</span>
                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block">Rules</span>
            </div>
        </div>
    </div>

    {{-- Bulk Actions Sticky Pill --}}
    <div id="bulkBar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 bg-slate-900 dark:bg-slate-800 text-white px-5 py-3 rounded-md shadow-lg items-center gap-4 border border-slate-700 animate-in slide-in-from-bottom-6">
        <div class="font-semibold text-xs flex items-center gap-2">
            <span id="bulkCount" class="w-5 h-5 rounded-full bg-slate-800 dark:bg-slate-700 border border-slate-600 flex items-center justify-center text-[10px] tabular-nums">0</span>
            Selected
        </div>
        <div class="flex items-center gap-2">
            <button type="button" data-action="bulk-cancel" class="px-3 py-1.5 hover:bg-white/10 rounded-sm text-xs font-medium transition-colors text-slate-300">Cancel</button>
            <button type="button" data-action="bulk-delete" data-proc class="px-3.5 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-sm text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5 disabled:opacity-50">
                {!! $icon('trash', 'w-3.5 h-3.5') !!} Delete All
            </button>
        </div>
    </div>

    {{-- CREATE SERVICE FORM --}}
    <div class="bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div class="flex items-center gap-2.5 mb-5 pb-3 border-b border-slate-100 dark:border-slate-700/60">
            {!! $icon('plus', 'w-5 h-5 text-slate-500') !!}
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Add New Service Category</h2>
        </div>

        <form id="createForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
            <div>
                <label class="{{ $labelClass }}">Service Name</label>
                <input type="text" name="name" required class="{{ $inputClass }}" placeholder="e.g. Dry Cleaning">
            </div>
            <div>
                <label class="{{ $labelClass }}">Turnaround Time</label>
                <input type="text" name="turnaround_time" required value="24hr" class="{{ $inputClass }}" placeholder="e.g. 24hr">
            </div>
            <div>
                <label class="{{ $labelClass }}">Cover Image</label>
                <div class="relative">
                    <input type="file" id="service_image" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    <div id="service_image_box" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium flex items-center gap-2 truncate text-slate-400">
                        {!! $icon('upload', 'w-4 h-4 shrink-0 text-slate-400') !!}
                        <span id="service_image_label" class="truncate">Upload cover image</span>
                    </div>
                </div>
            </div>
            <div class="sm:col-span-2 lg:col-span-1">
                <label class="{{ $labelClass }}">Short Description</label>
                <textarea rows="2" name="description" class="{{ $inputClass }} resize-none" placeholder="Brief overview..."></textarea>
            </div>
            <div class="sm:col-span-2 lg:col-span-1">
                <label class="{{ $labelClass }}">Detailed Description</label>
                <textarea rows="2" name="long_description" class="{{ $inputClass }} resize-none" placeholder="Comprehensive details..."></textarea>
            </div>
            <div>
                <label class="{{ $labelClass }}">Gallery Images</label>
                <div class="relative">
                    <input type="file" id="service_gallery" multiple accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    <div id="service_gallery_box" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium flex items-center gap-2 truncate text-slate-400">
                        {!! $icon('image', 'w-4 h-4 shrink-0 text-slate-400') !!}
                        <span id="service_gallery_label" class="truncate">Select multiple gallery photos</span>
                    </div>
                </div>
            </div>
            <div class="sm:col-span-2 lg:col-span-3 pt-2">
                <button type="submit" data-proc class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm flex items-center justify-center gap-2 disabled:opacity-50">
                    <span id="createSpinner" class="hidden">{!! $spinner('w-4 h-4') !!}</span> Save Service Category
                </button>
            </div>
        </form>
    </div>

    {{-- SERVICE LIST --}}
    <div class="flex flex-col gap-4">
        <div id="selectAllRow" class="flex items-center gap-3 px-1">
            <input type="checkbox" id="selectAll" class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
            <label for="selectAll" class="text-xs font-semibold text-slate-500 uppercase tracking-wider cursor-pointer">Select All Catalog Items</label>
        </div>
        <div id="serviceList" class="space-y-4"></div>
    </div>

    {{-- EDIT SERVICE MODAL --}}
    <div id="editModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 items-center justify-center p-4 backdrop-blur-sm animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 max-w-xl w-full rounded-md border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Modify Service Category</h2>
                <button type="button" data-action="close-edit" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1" aria-label="Close">
                    {!! $icon('x', 'w-5 h-5') !!}
                </button>
            </div>
            <div class="p-5 sm:p-6 overflow-y-auto flex-1">
                <form id="editForm" class="space-y-4">
                    <div>
                        <label class="{{ $labelClass }}">Service Name</label>
                        <input type="text" id="edName" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Short Description</label>
                        <textarea id="edDesc" rows="2" class="{{ $inputClass }} resize-none"></textarea>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Detailed Description</label>
                        <textarea id="edLong" rows="3" class="{{ $inputClass }} resize-none"></textarea>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Turnaround Time</label>
                        <input type="text" id="edTurn" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Replace Cover Image (Optional)</label>
                        <input type="file" id="edImage" accept="image/*" class="{{ $fileClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Add Gallery Images (Optional)</label>
                        <input type="file" id="edGallery" multiple accept="image/*" class="{{ $fileClass }}">
                    </div>
                    <div class="pt-4 flex gap-3 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" data-action="close-edit" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Cancel</button>
                        <button type="submit" id="editSubmit" data-proc class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Original React client called '/admin/services' on the API base. Adjust if your routes differ.
    const API_BASE = @json(url('/api/admin/services'));
    const FALLBACK_IMG = 'https://images.unsplash.com/photo-1517677208171-0bc6725a3e60?q=80&w=600&auto=format&fit=crop';
    const ICON_PATHS = {!! \Illuminate\Support\Js::from($iconPaths) !!};

    // ---- State (seeded server-side) --------------------------------------
    let services = {!! \Illuminate\Support\Js::from($services) !!};
    let selected = new Set();
    let activeServiceId = null;
    let editingId = null;
    let isProcessing = false;
    let toastTimer = null;

    const $ = (id) => document.getElementById(id);
    const svg = (name, cls) =>
        `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">${ICON_PATHS[name]}</svg>`;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    const INPUT = @json($inputClass);

    // ---- Toast -----------------------------------------------------------
    function showToast(type, message) {
        const ok = type === 'success';
        const host = $('toastHost');
        clearTimeout(toastTimer);
        host.innerHTML = `
            <div class="fixed top-6 right-6 z-[60] max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${ok
                ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
                : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'}">
                ${svg(ok ? 'check-circle' : 'alert-circle', 'w-5 h-5 shrink-0')}
                <p class="text-sm font-medium whitespace-pre-line">${esc(message)}</p>
            </div>`;
        toastTimer = setTimeout(() => { host.innerHTML = ''; }, 4000);
    }

    // ---- API -------------------------------------------------------------
    async function apiFetch(path, { method = 'GET', body = null } = {}) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        };
        let payload = body;
        if (body && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            payload = JSON.stringify(body);
        }
        const res = await fetch(API_BASE + path, { method, headers, body: payload, credentials: 'same-origin' });
        let data = null;
        try { data = await res.json(); } catch (e) { /* non-JSON response */ }
        if (!res.ok) {
            const err = new Error('HTTP ' + res.status);
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    }

    function apiError(err) {
        if (err.status === 422 && err.data?.errors) {
            const msgs = Object.values(err.data.errors).flat().join('\n');
            showToast('error', 'Validation Error: ' + msgs);
        } else {
            showToast('error', err.data?.message || 'Action failed. Please try again.');
        }
    }

    async function fetchServices() {
        try {
            const data = await apiFetch('');
            services = Array.isArray(data) ? data : (data?.data || []);
            // drop selections that no longer exist
            const ids = new Set(services.map(s => s.id));
            selected = new Set([...selected].filter(id => ids.has(id)));
            if (activeServiceId !== null && !ids.has(activeServiceId)) activeServiceId = null;
            renderServices();
        } catch (err) {
            console.error('Failed to fetch services', err);
            showToast('error', 'Failed to fetch services.');
        }
    }

    function setProcessing(on) {
        isProcessing = on;
        document.querySelectorAll('[data-proc]').forEach(b => { b.disabled = on; });
        $('createSpinner').classList.toggle('hidden', !on || !$('createForm').dataset.creating);
        $('editSubmit').textContent = (on && editingId !== null) ? 'Saving...' : 'Save Changes';
    }

    // ---- Rendering -------------------------------------------------------
    const BTN_ACTIVE = 'bg-slate-900 text-white border-slate-900 dark:bg-indigo-600 dark:border-indigo-600';
    const BTN_IDLE = 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-600 dark:text-slate-200';
    const drawerBtnClass = (active) =>
        'px-3.5 py-1.5 font-semibold text-xs rounded-sm transition-colors border shadow-sm ' + (active ? BTN_ACTIVE : BTN_IDLE);
    const drawerBtnLabel = (active) => active ? 'Hide Pricing Rules' : '+ Add Pricing Rule';

    function ruleCard(serviceId, rule) {
        return `
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-sm p-3.5 flex items-center justify-between shadow-sm">
            <div>
                <h4 class="font-semibold text-xs text-slate-900 dark:text-white">${esc(rule.item_name)}</h4>
                <div class="flex items-center gap-2 mt-1">
                    <span class="bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 px-1.5 py-0.5 rounded-sm text-[9px] font-semibold uppercase tracking-wider">${esc(String(rule.pricing_model || '').replace(/_/g, ' '))}</span>
                    <span class="font-semibold text-slate-900 dark:text-white text-xs tabular-nums">KES ${esc(Number(rule.price).toLocaleString())}</span>
                </div>
            </div>
            <button type="button" data-action="delete-rule" data-service="${serviceId}" data-rule="${rule.id}"
                class="w-7 h-7 rounded-sm bg-slate-50 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:bg-slate-800 dark:hover:bg-red-500/10 flex items-center justify-center transition-colors" aria-label="Delete rule">
                ${svg('x', 'w-3.5 h-3.5')}
            </button>
        </div>`;
    }

    function serviceCard(s) {
        const isSel = selected.has(s.id);
        const isActive = activeServiceId === s.id;
        const rules = s.pricing_rules || [];
        const gallery = s.gallery || [];
        const outerCls = isSel ? 'border-indigo-500 ring-1 ring-indigo-500' : 'border-slate-200 dark:border-slate-700';
        const secBtn = 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-300 px-3 py-1.5 rounded-sm text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-1.5 shadow-sm';

        return `
        <div data-card="${s.id}" class="bg-white dark:bg-slate-800 rounded-md border transition-all duration-200 overflow-hidden ${outerCls}">
            <div class="flex flex-col md:flex-row items-stretch">

                <div class="w-full md:w-56 shrink-0 h-40 md:h-auto bg-slate-100 dark:bg-slate-900 relative">
                    <img src="${esc(s.image_url || FALLBACK_IMG)}" alt="${esc(s.name)}" class="w-full h-full object-cover">
                    <div class="absolute top-3 left-3">
                        <input type="checkbox" class="js-select-one w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer shadow-sm" data-id="${s.id}" ${isSel ? 'checked' : ''}>
                    </div>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between min-w-0">
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                            <h3 class="text-base font-semibold text-slate-900 dark:text-white">${esc(s.name)}</h3>
                            <span class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600 px-2 py-0.5 rounded-sm text-[10px] font-semibold uppercase tracking-wider w-fit">${esc(s.turnaround_time)} Turnaround</span>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-4">${esc(s.description || 'Premium garment care service.')}</p>
                        ${gallery.length ? `
                        <div class="flex items-center gap-2 mb-4">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Gallery:</span>
                            <div class="flex gap-1.5 overflow-x-auto">
                                ${gallery.map(u => `<img src="${esc(u)}" alt="Gallery thumb" class="w-8 h-8 rounded-sm object-cover border border-slate-200 dark:border-slate-700 shadow-sm">`).join('')}
                            </div>
                        </div>` : ''}
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-4 border-t border-slate-100 dark:border-slate-700/60">
                        <button type="button" data-action="edit" data-id="${s.id}" class="${secBtn}">${svg('edit', 'w-3.5 h-3.5')} Edit</button>
                        <button type="button" data-action="duplicate" data-id="${s.id}" data-proc class="${secBtn} disabled:opacity-50">${svg('copy', 'w-3.5 h-3.5')} Duplicate</button>
                        <button type="button" data-action="delete" data-id="${s.id}" class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10 px-3 py-1.5 rounded-sm text-xs font-semibold transition-colors flex items-center gap-1.5">${svg('trash', 'w-3.5 h-3.5')} Delete</button>

                        <div class="flex-1"></div>

                        <button type="button" data-action="toggle-drawer" data-id="${s.id}" data-toggle-btn class="${drawerBtnClass(isActive)}">${drawerBtnLabel(isActive)}</button>
                    </div>

                    <div data-drawer="${s.id}" class="${isActive ? '' : 'hidden '}mt-5 pt-5 border-t border-dashed border-slate-200 dark:border-slate-700 animate-in fade-in">
                        <form data-pricing-form="${s.id}" class="bg-slate-50 dark:bg-slate-900/50 p-4 rounded-sm mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end border border-slate-200 dark:border-slate-700">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Item / Garment Name</label>
                                <input type="text" name="item_name" required class="${INPUT}" placeholder="e.g. Silk Dress">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Pricing Model</label>
                                <select name="pricing_model" class="${INPUT}">
                                    <option value="per_piece">Per Piece / Item</option>
                                    <option value="per_pair">Per Pair</option>
                                    <option value="per_ft">Per Sq. Ft. (Carpet Size)</option>
                                    <option value="per_kg">Per Kilogram (KG)</option>
                                    <option value="bulk">Bulk Bag</option>
                                    <option value="commercial">Commercial Rate</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Price (KES)</label>
                                <input type="number" name="price" required min="0" step="0.01" class="${INPUT}" placeholder="0.00">
                            </div>
                            <div>
                                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium h-[41px] rounded-sm text-xs transition-colors shadow-sm">Save Rule</button>
                            </div>
                        </form>

                        ${rules.length ? `
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            ${rules.map(r => ruleCard(s.id, r)).join('')}
                        </div>` : `
                        <div class="text-center py-6 bg-slate-50 dark:bg-slate-900/40 rounded-sm border border-slate-200 dark:border-slate-700">
                            <p class="text-xs font-medium text-slate-500">No pricing rules established for this service yet.</p>
                        </div>`}
                    </div>
                </div>
            </div>
        </div>`;
    }

    function emptyState() {
        return `
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-md p-12 text-center flex flex-col items-center">
            ${svg('layers', 'w-10 h-10 text-slate-300 dark:text-slate-600 mb-3')}
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">No Services Found</h3>
            <p class="text-xs text-slate-500 mt-1">Use the form above to add your first service category.</p>
        </div>`;
    }

    function renderServices() {
        $('serviceList').innerHTML = services.length ? services.map(serviceCard).join('') : emptyState();
        $('statServices').textContent = services.length;
        $('statRules').textContent = services.reduce((n, s) => n + (s.pricing_rules?.length || 0), 0);
        document.querySelectorAll('#serviceList [data-proc]').forEach(b => { b.disabled = isProcessing; });
        syncSelection();
    }

    // Lightweight update (no re-render) so form inputs inside drawers are never lost
    function syncSelection() {
        document.querySelectorAll('[data-card]').forEach(card => {
            const on = selected.has(Number(card.dataset.card));
            card.classList.toggle('border-indigo-500', on);
            card.classList.toggle('ring-1', on);
            card.classList.toggle('ring-indigo-500', on);
            card.classList.toggle('border-slate-200', !on);
            card.classList.toggle('dark:border-slate-700', !on);
            const cb = card.querySelector('.js-select-one');
            if (cb) cb.checked = on;
        });
        $('selectAll').checked = services.length > 0 && selected.size === services.length;
        $('selectAllRow').classList.toggle('hidden', services.length === 0);
        $('bulkCount').textContent = selected.size;
        const bar = $('bulkBar');
        bar.classList.toggle('hidden', selected.size === 0);
        bar.classList.toggle('flex', selected.size > 0);
    }

    // ---- Create ----------------------------------------------------------
    function bindFileLabel(inputId, labelId, boxId, emptyText, multi) {
        $(inputId).addEventListener('change', (e) => {
            const files = e.target.files;
            const has = files && files.length;
            $(labelId).textContent = has ? (multi ? `${files.length} gallery file(s)` : files[0].name) : emptyText;
            $(boxId).classList.toggle('text-slate-400', !has);
            $(boxId).classList.toggle('text-slate-900', !!has);
            $(boxId).classList.toggle('dark:text-white', !!has);
        });
    }
    bindFileLabel('service_image', 'service_image_label', 'service_image_box', 'Upload cover image', false);
    bindFileLabel('service_gallery', 'service_gallery_label', 'service_gallery_box', 'Select multiple gallery photos', true);

    $('createForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isProcessing) return;
        const form = e.currentTarget;

        const fd = new FormData();
        fd.append('name', form.elements['name'].value);
        fd.append('description', form.elements['description'].value);
        fd.append('long_description', form.elements['long_description'].value);
        fd.append('turnaround_time', form.elements['turnaround_time'].value);
        const img = $('service_image').files[0];
        if (img) fd.append('image_file', img);
        Array.from($('service_gallery').files).forEach(f => fd.append('gallery[]', f));

        form.dataset.creating = '1';
        setProcessing(true);
        try {
            await apiFetch('', { method: 'POST', body: fd });
            form.reset();
            form.elements['turnaround_time'].value = '24hr';
            $('service_image').value = '';
            $('service_gallery').value = '';
            $('service_image').dispatchEvent(new Event('change'));
            $('service_gallery').dispatchEvent(new Event('change'));
            showToast('success', 'Service created successfully.');
            await fetchServices();
        } catch (err) {
            apiError(err);
        } finally {
            delete form.dataset.creating;
            setProcessing(false);
        }
    });

    // ---- Edit ------------------------------------------------------------
    function openEdit(id) {
        const s = services.find(x => x.id === id);
        if (!s) return;
        editingId = id;
        $('edName').value = s.name || '';
        $('edDesc').value = s.description || '';
        $('edLong').value = s.long_description || '';
        $('edTurn').value = s.turnaround_time || '';
        $('edImage').value = '';
        $('edGallery').value = '';
        const m = $('editModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeEdit() {
        editingId = null;
        const m = $('editModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    $('editForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (editingId === null || isProcessing) return;

        const fd = new FormData();
        // NOTE: no _method spoof – the update route is a plain POST (matches the original client)
        fd.append('name', $('edName').value);
        fd.append('description', $('edDesc').value || '');
        fd.append('long_description', $('edLong').value || '');
        fd.append('turnaround_time', $('edTurn').value);
        const img = $('edImage').files[0];
        if (img) fd.append('image_file', img);
        Array.from($('edGallery').files).forEach(f => fd.append('gallery[]', f));

        setProcessing(true);
        try {
            await apiFetch('/' + editingId, { method: 'POST', body: fd });
            closeEdit();
            showToast('success', 'Service updated successfully.');
            await fetchServices();
        } catch (err) {
            apiError(err);
        } finally {
            setProcessing(false);
        }
    });

    // ---- Delete / duplicate / bulk --------------------------------------
    async function deleteService(id) {
        if (!confirm('Are you sure you want to delete this service and all its pricing rules?')) return;
        try {
            await apiFetch('/' + id, { method: 'DELETE' });
            selected.delete(id);
            showToast('success', 'Service deleted successfully.');
            await fetchServices();
        } catch (err) {
            showToast('error', 'Failed to delete service.');
        }
    }

    async function duplicateService(id) {
        const s = services.find(x => x.id === id);
        if (!s || isProcessing) return;
        if (!confirm(`Duplicate ${s.name}?`)) return;

        const fd = new FormData();
        fd.append('name', `Copy of ${s.name}`);
        fd.append('description', s.description || '');
        fd.append('long_description', s.long_description || '');
        fd.append('turnaround_time', s.turnaround_time);

        setProcessing(true);
        try {
            await apiFetch('', { method: 'POST', body: fd });
            showToast('success', 'Service duplicated successfully.');
            await fetchServices();
        } catch (err) {
            apiError(err);
        } finally {
            setProcessing(false);
        }
    }

    async function bulkDelete() {
        if (selected.size === 0 || isProcessing) return;
        if (!confirm(`Are you sure you want to delete ${selected.size} selected services?`)) return;

        setProcessing(true);
        try {
            await apiFetch('/bulk-delete', { method: 'POST', body: { ids: [...selected] } });
            selected.clear();
            showToast('success', 'Selected services deleted successfully.');
            await fetchServices();
        } catch (err) {
            showToast('error', 'Failed to delete selected services.');
        } finally {
            setProcessing(false);
        }
    }

    // ---- Pricing ---------------------------------------------------------
    function toggleDrawer(id) {
        activeServiceId = activeServiceId === id ? null : id;
        document.querySelectorAll('[data-drawer]').forEach(d => {
            d.classList.toggle('hidden', Number(d.dataset.drawer) !== activeServiceId);
        });
        document.querySelectorAll('[data-toggle-btn]').forEach(b => {
            const active = Number(b.dataset.id) === activeServiceId;
            b.className = drawerBtnClass(active);
            b.textContent = drawerBtnLabel(active);
        });
    }

    async function addPricing(form) {
        const serviceId = Number(form.dataset.pricingForm);
        const payload = {
            item_name: form.elements['item_name'].value,
            pricing_model: form.elements['pricing_model'].value,
            price: form.elements['price'].value,
        };
        try {
            await apiFetch(`/${serviceId}/pricing`, { method: 'POST', body: payload });
            activeServiceId = null; // original behaviour: close drawer after saving
            showToast('success', 'Pricing rule added successfully.');
            await fetchServices();
        } catch (err) {
            showToast('error', 'Failed to add pricing rule.');
        }
    }

    async function deletePricing(serviceId, ruleId) {
        if (!confirm('Delete this pricing rule?')) return;
        try {
            await apiFetch(`/${serviceId}/pricing/${ruleId}`, { method: 'DELETE' });
            showToast('success', 'Pricing rule deleted successfully.');
            await fetchServices();
        } catch (err) {
            showToast('error', 'Failed to delete pricing rule.');
        }
    }

    // ---- Event wiring (delegation) --------------------------------------
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action]');
        if (!el) return;
        const id = Number(el.dataset.id);

        switch (el.dataset.action) {
            case 'edit': openEdit(id); break;
            case 'duplicate': duplicateService(id); break;
            case 'delete': deleteService(id); break;
            case 'toggle-drawer': toggleDrawer(id); break;
            case 'delete-rule': deletePricing(Number(el.dataset.service), Number(el.dataset.rule)); break;
            case 'bulk-cancel': selected.clear(); syncSelection(); break;
            case 'bulk-delete': bulkDelete(); break;
            case 'close-edit': closeEdit(); break;
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.id === 'selectAll') {
            selected = e.target.checked ? new Set(services.map(s => s.id)) : new Set();
            syncSelection();
        } else if (e.target.classList.contains('js-select-one')) {
            const id = Number(e.target.dataset.id);
            if (selected.has(id)) selected.delete(id); else selected.add(id);
            syncSelection();
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('[data-pricing-form]');
        if (form) {
            e.preventDefault();
            addPricing(form);
        }
    });

    // ---- Boot (data already inlined – no loading state) ------------------
    renderServices();
})();
</script>

</x-layouts.app>