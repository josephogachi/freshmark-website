@props(['title' => 'Admin'])
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Js;
    use Illuminate\Support\Str;

    /* ---------- Current user ---------- */
    $user         = auth()->user();
    $role         = $user->role ?? 'staff';
    $userName     = $user->name ?? 'User';
    $userEmail    = $user->email ?? '';
    $userInitials = strtoupper(mb_substr($userName, 0, 2)) ?: 'U';

    $roleNames = [
        'super_admin' => 'System Controller',
        'admin'       => 'Store Manager',
        'frontdesk'   => 'Frontdesk',
        'staff'       => 'Staff Member',
    ];
    $roleLabel = $roleNames[$role] ?? Str::headline((string) $role);

    $branchName = null;
    try {
        if (! empty($user->branch_id)) {
            $branchName = DB::table('branches')->where('id', $user->branch_id)->value('name');
        }
    } catch (\Throwable $e) {
        $branchName = null;
    }

    /* ---------- Initial notifications ---------- */
    $notifications = [];
    $unreadCount   = 0;
    try {
        if ($user) {
            $base = DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->where('notifiable_type', get_class($user));

            $notifications = (clone $base)->orderByDesc('created_at')->limit(20)->get()->map(fn ($n) => [
                'id'         => $n->id,
                'data'       => json_decode($n->data, true) ?: [],
                'read_at'    => $n->read_at,
                'created_at' => \Illuminate\Support\Carbon::parse($n->created_at)->toIso8601String(),
            ])->values()->all();

            $unreadCount = (clone $base)->whereNull('read_at')->count();
        }
    } catch (\Throwable $e) {
        \Log::error('Layout notifications load failed: ' . $e->getMessage());
        $notifications = [];
        $unreadCount   = 0;
    }

    /* ---------- Icons ---------- */
    $iconPaths = [
        'home'          => '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'shopping-cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/>',
        'file-text'     => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
        'star'          => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'mail'          => '<path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
        'users'         => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
        'activity'      => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'layers'        => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'settings'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        'building'      => '<rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01"/>',
        'bar-chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'sun'           => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon'          => '<path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>',
        'monitor'       => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'bell'          => '<path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/>',
        'log-out'       => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'          => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'x'             => '<path d="M18 6L6 18M6 6l12 12"/>',
        'search'        => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>',
        'chevrons-left' => '<path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/>',
        'chevron-down'  => '<path d="M6 9l6 6 6-6"/>',
        'external'      => '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/>',
        'check'         => '<path d="M20 6L9 17l-5-5"/>',
        'wifi-off'      => '<path d="M1 1l22 22M16.72 11.06A10.94 10.94 0 0119 12.55M5 12.55a10.94 10.94 0 015.17-2.39M10.71 5.05A16 16 0 0122.58 9M1.42 9a15.91 15.91 0 014.7-2.88M8.53 16.11a6 6 0 016.95 0M12 20h.01"/>',
    ];

    $icon = fn (string $name, string $class = 'w-4 h-4') =>
        '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconPaths[$name] . '</svg>';

    /* ---------- Navigation ---------- */
    $path      = '/' . trim(request()->path(), '/');
    $isManager = in_array($role, ['admin', 'super_admin'], true);

    $sections = [
        [
            'label' => 'Daily Operations',
            'show'  => true,
            'items' => [
                ['href' => '/admin',                 'icon' => 'home',          'label' => 'Overview'],
                ['href' => '/admin/orders',          'icon' => 'shopping-cart', 'label' => 'POS Checkout'],
                ['href' => '/admin/orders/tracking', 'icon' => 'file-text',     'label' => 'Order Tracking'],
                ['href' => '/admin/messages',        'icon' => 'mail',          'label' => 'Contact Messages'],
            ],
        ],
        [
            'label' => 'Management',
            'show'  => $isManager,
            'items' => [
                ['href' => '/admin/reports',    'icon' => 'bar-chart', 'label' => 'Reports & Analytics'],
                ['href' => '/admin/customers',  'icon' => 'users',     'label' => 'Customers (CRM)'],
                ['href' => '/admin/reviews',    'icon' => 'star',      'label' => 'Customer Reviews'],
                ['href' => '/admin/operations', 'icon' => 'activity',  'label' => 'Finance & Operations'],
                ['href' => '/admin/services',   'icon' => 'layers',    'label' => 'Services & Pricing'],
                ['href' => '/admin/staff',      'icon' => 'users',     'label' => 'Team & Staff'],
                ['href' => '/admin/settings',   'icon' => 'settings',  'label' => 'Website CMS'],
                ['href' => '/admin/newsletter', 'icon' => 'mail',      'label' => 'Newsletter Subscribers'],
            ],
        ],
        [
            'label' => 'System Access',
            'show'  => $role === 'super_admin',
            'items' => [
                ['href' => '/admin/branches', 'icon' => 'building', 'label' => 'Manage Branches'],
            ],
        ],
    ];

    // Flatten visible items and pick the single best (longest) match as "active"
    $visible = [];
    foreach ($sections as $s) {
        if ($s['show']) {
            foreach ($s['items'] as $it) {
                $visible[] = $it;
            }
        }
    }

    $activeHref = null;
    $best = -1;
    foreach ($visible as $it) {
        $h = $it['href'];
        $match = $h === '/admin' ? $path === '/admin' : ($path === $h || str_starts_with($path, $h . '/'));
        if ($match && strlen($h) > $best) {
            $best = strlen($h);
            $activeHref = $h;
        }
    }

    $current     = collect($visible)->firstWhere('href', $activeHref);
    $pageHeading = $current['label'] ?? Str::headline(last(request()->segments()) ?: 'Dashboard');

    $paletteItems = array_map(fn ($it) => [
        'label' => $it['label'],
        'group' => 'Page',
        'url'   => url($it['href']),
    ], $visible);

    $menuItem = 'w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 transition-colors text-left';
    $iconBtn  = 'relative inline-flex items-center justify-center h-9 w-9 rounded-lg text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/60 hover:text-slate-900 dark:hover:text-white transition-colors';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#F4F5F7">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>

    {{-- Apply saved theme + sidebar state before first paint (no flash) --}}
    <script>
        (function () {
            try {
                var r = document.documentElement;
                var t = localStorage.getItem('theme') || 'system';
                var dark = t === 'dark' || (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                r.classList.toggle('dark', dark);
                r.style.colorScheme = dark ? 'dark' : 'light';
                if (localStorage.getItem('sidebar') === 'collapsed') r.setAttribute('data-sb', 'collapsed');
            } catch (e) {}
        })();
    </script>

    <style>
        .custom-scrollbar { scrollbar-width: thin; scrollbar-color: rgba(148,163,184,.45) transparent; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148,163,184,.45); border-radius: 9999px; }

        /* Tailwind v4 slides elements with the `translate` property, so both are listed */
        #sidebar { transition: transform .3s ease, translate .3s ease, width .2s ease; }
        #collapseIcon { transition: transform .2s ease; }

        @media (min-width: 1024px) {
            html[data-sb="collapsed"] #sidebar { width: 4.5rem; }
            html[data-sb="collapsed"] .sb-hide { display: none !important; }
            html[data-sb="collapsed"] .sb-item { justify-content: center; padding-left: 0; padding-right: 0; }
            html[data-sb="collapsed"] .sb-brand { justify-content: center; padding-left: 0; padding-right: 0; }
            html[data-sb="collapsed"] .sb-profile { justify-content: center; }
            html[data-sb="collapsed"] .sb-section { height: 1px; padding: 0; margin: .75rem .75rem; background: rgba(148,163,184,.3); overflow: hidden; font-size: 0; border: 0; }
            html[data-sb="collapsed"] #collapseIcon { transform: rotate(180deg); }
        }
        @media (prefers-reduced-motion: reduce) { #sidebar, #collapseIcon { transition: none; } }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-[#F4F5F7] dark:bg-slate-900 text-slate-900 dark:text-slate-100">

<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:bg-white focus:text-slate-900 focus:px-4 focus:py-2 focus:rounded-lg focus:shadow-lg">Skip to content</a>

<div class="flex h-[100dvh] overflow-hidden font-sans">

    {{-- Mobile overlay --}}
    <div id="mobileOverlay" class="hidden fixed inset-0 bg-slate-900/60 z-40 lg:hidden backdrop-blur-sm"></div>

    {{-- ================= SIDEBAR ================= --}}
    <aside id="sidebar" aria-label="Main navigation"
        class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] lg:w-64 lg:static lg:translate-x-0 -translate-x-full bg-white dark:bg-slate-800 flex flex-col border-r border-slate-200 dark:border-slate-700 shadow-xl lg:shadow-none">

        {{-- Brand --}}
        <div class="sb-brand h-16 shrink-0 flex items-center justify-between px-5 border-b border-slate-200 dark:border-slate-700">
            <a href="{{ url('/admin') }}" class="font-extrabold text-lg tracking-tight text-[#1A1C4B] dark:text-white">F<span class="sb-hide">reshMark</span><span class="text-[#f97316]">.</span></a>
            <button type="button" id="closeSidebarBtn" class="lg:hidden {{ $iconBtn }}" aria-label="Close menu">
                {!! $icon('x', 'w-5 h-5') !!}
            </button>
        </div>

        {{-- Links --}}
        <nav class="flex-1 px-3 py-4 overflow-y-auto custom-scrollbar">
            @php $first = true; @endphp
            @foreach ($sections as $section)
                @continue(! $section['show'])

                <div class="sb-section text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2 px-3 {{ $first ? '' : 'mt-5 pt-4 border-t border-slate-100 dark:border-slate-700/60' }}">{{ $section['label'] }}</div>
                @php $first = false; @endphp

                <div class="space-y-1">
                    @foreach ($section['items'] as $it)
                        @php $active = $it['href'] === $activeHref; @endphp
                        <a href="{{ url($it['href']) }}" title="{{ $it['label'] }}" @if ($active) aria-current="page" @endif
                            class="sb-item group relative flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-semibold transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] {{ $active
                                ? 'bg-[#1A1C4B] text-white shadow-sm dark:bg-indigo-500/20 dark:text-white'
                                : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/50 hover:text-[#1A1C4B] dark:hover:text-white' }}">
                            {!! $icon($it['icon'], 'w-[18px] h-[18px] shrink-0 transition-colors ' . ($active ? 'text-[#f97316]' : 'group-hover:text-[#f97316]')) !!}
                            <span class="sb-hide truncate">{{ $it['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        {{-- Profile + collapse --}}
        <div class="shrink-0 p-3 border-t border-slate-200 dark:border-slate-700 space-y-2">
            <div class="sb-profile flex items-center gap-3 px-1.5 py-1 min-w-0">
                <div class="h-9 w-9 rounded-lg bg-[#1A1C4B] dark:bg-slate-700 flex items-center justify-center text-white font-bold text-xs shrink-0">{{ $userInitials }}</div>
                <div class="sb-hide flex flex-col min-w-0">
                    <span class="text-xs font-bold text-[#1A1C4B] dark:text-white truncate">{{ $userName }}</span>
                    <span class="text-[10px] font-semibold text-[#f97316] uppercase tracking-wider truncate">{{ $roleLabel }}</span>
                </div>
            </div>
            <button type="button" id="collapseBtn" aria-label="Collapse sidebar" title="Collapse sidebar"
                class="hidden lg:flex w-full items-center justify-center gap-2 py-2 rounded-lg text-xs font-semibold text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/50 transition-colors">
                <span id="collapseIcon">{!! $icon('chevrons-left', 'w-4 h-4') !!}</span>
                <span class="sb-hide">Collapse</span>
            </button>
        </div>
    </aside>

    {{-- ================= MAIN ================= --}}
    <div class="flex-1 flex flex-col min-w-0 relative">

        {{-- Offline banner --}}
        <div id="offlineBar" role="status" class="hidden items-center justify-center gap-2 bg-amber-500 text-white text-xs font-semibold px-4 py-1.5">
            {!! $icon('wifi-off', 'w-3.5 h-3.5') !!} You are offline. Changes will not save until you reconnect.
        </div>

        {{-- Topbar --}}
        <header class="h-16 shrink-0 bg-white/90 dark:bg-slate-800/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3 px-3 sm:px-4 lg:px-6 z-30">

            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button type="button" id="openSidebarBtn" class="lg:hidden {{ $iconBtn }} -ml-1" aria-label="Open menu" aria-controls="sidebar">
                    {!! $icon('menu', 'w-5 h-5') !!}
                </button>
                <div class="min-w-0">
                    <p class="hidden sm:block text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate">
                        Admin<span class="mx-1.5 text-slate-300 dark:text-slate-600">/</span>{{ $pageHeading }}
                    </p>
                    <h1 class="text-sm sm:text-[15px] font-bold tracking-tight text-[#1A1C4B] dark:text-white truncate">{{ $pageHeading }}</h1>
                </div>
                @if ($branchName)
                    <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-700 text-[10px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 truncate max-w-[160px]">{{ $branchName }}</span>
                @endif
            </div>

            <div class="flex items-center gap-1 sm:gap-2">

                {{-- Search --}}
                <button type="button" id="searchBtn" aria-label="Search"
                    class="hidden md:flex items-center gap-2 h-9 pl-3 pr-2 w-52 lg:w-64 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-400 text-xs hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                    {!! $icon('search', 'w-4 h-4') !!}
                    <span class="flex-1 text-left">Search pages…</span>
                    <kbd id="kbdHint" class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold">Ctrl K</kbd>
                </button>
                <button type="button" id="searchBtnMobile" aria-label="Search" class="md:hidden {{ $iconBtn }}">
                    {!! $icon('search', 'w-[18px] h-[18px]') !!}
                </button>

                <a href="{{ url('/') }}" target="_blank" rel="noopener" title="View website" aria-label="View website" class="hidden sm:inline-flex {{ $iconBtn }}">
                    {!! $icon('external', 'w-[18px] h-[18px]') !!}
                </a>

                <div id="liveClock" class="hidden xl:flex items-center text-[11px] font-bold text-slate-500 dark:text-slate-400 px-3 h-9 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 tabular-nums uppercase tracking-wider"></div>

                {{-- Theme menu --}}
                <div class="relative" data-menu>
                    <button type="button" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="Theme" title="Theme" class="{{ $iconBtn }}">
                        <span data-theme-icon="light" class="hidden">{!! $icon('sun', 'w-[18px] h-[18px]') !!}</span>
                        <span data-theme-icon="dark" class="hidden">{!! $icon('moon', 'w-[18px] h-[18px]') !!}</span>
                        <span data-theme-icon="system">{!! $icon('monitor', 'w-[18px] h-[18px]') !!}</span>
                    </button>
                    <div data-menu-panel class="hidden absolute right-0 mt-2 w-44 p-1.5 bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-slate-200 dark:border-slate-700 z-50">
                        @foreach ([['light', 'Light', 'sun'], ['dark', 'Dark', 'moon'], ['system', 'System', 'monitor']] as [$tv, $tl, $ti])
                            <button type="button" data-theme-opt="{{ $tv }}" class="{{ $menuItem }}">
                                {!! $icon($ti, 'w-4 h-4 text-slate-400') !!}
                                <span class="flex-1">{{ $tl }}</span>
                                <span data-check class="hidden text-[#f97316]">{!! $icon('check', 'w-4 h-4') !!}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Notifications --}}
                <div class="relative" data-menu id="notifWrap">
                    <button type="button" data-menu-btn id="notifToggle" aria-haspopup="true" aria-expanded="false" aria-label="Notifications" title="Notifications" class="{{ $iconBtn }}">
                        {!! $icon('bell', 'w-[18px] h-[18px]') !!}
                        <span id="notifBadge" class="hidden absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 bg-[#f97316] text-white text-[9px] font-bold items-center justify-center rounded-full tabular-nums border-2 border-white dark:border-slate-800"></span>
                    </button>

                    <div data-menu-panel id="notifPanel"
                        class="hidden fixed inset-x-3 top-[4.25rem] sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96 bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-slate-200 dark:border-slate-700 z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                            <h3 class="font-bold text-[#1A1C4B] dark:text-white text-xs">Alerts &amp; Notifications</h3>
                            <button type="button" id="markAllBtn" class="hidden text-[10px] uppercase tracking-wider font-bold text-[#f97316] hover:text-[#ea580c] transition-colors">Mark all read</button>
                        </div>
                        <div id="notifList" class="max-h-[60vh] overflow-y-auto custom-scrollbar"></div>
                    </div>
                </div>

                {{-- User menu --}}
                <div class="relative" data-menu>
                    <button type="button" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="Account menu"
                        class="flex items-center gap-1.5 h-9 pl-1 pr-1.5 sm:pr-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700/60 transition-colors">
                        <span class="h-7 w-7 rounded-md bg-[#1A1C4B] dark:bg-indigo-500/30 text-white text-[11px] font-bold flex items-center justify-center">{{ $userInitials }}</span>
                        <span class="hidden sm:inline text-slate-400">{!! $icon('chevron-down', 'w-3.5 h-3.5') !!}</span>
                    </button>
                    <div data-menu-panel class="hidden absolute right-0 mt-2 w-64 bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-slate-200 dark:border-slate-700 z-50 overflow-hidden">
                        <div class="px-4 py-3.5 border-b border-slate-200 dark:border-slate-700">
                            <p class="text-sm font-bold text-[#1A1C4B] dark:text-white truncate">{{ $userName }}</p>
                            @if ($userEmail)<p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $userEmail }}</p>@endif
                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                <span class="px-2 py-0.5 rounded-full bg-[#f97316]/10 text-[#f97316] text-[10px] font-bold uppercase tracking-wider">{{ $roleLabel }}</span>
                                @if ($branchName)<span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 text-[10px] font-bold uppercase tracking-wider">{{ $branchName }}</span>@endif
                            </div>
                        </div>
                        <div class="p-1.5">
                            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="{{ $menuItem }}">{!! $icon('external', 'w-4 h-4 text-slate-400') !!} View website</a>
                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="{{ $menuItem }} !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-500/10">
                                    {!! $icon('log-out', 'w-4 h-4') !!} Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page content --}}
        <main id="main" tabindex="-1" class="flex-1 overflow-y-auto overflow-x-hidden p-3 sm:p-6 lg:p-8 pb-[max(1rem,env(safe-area-inset-bottom))] custom-scrollbar outline-none">

            {{-- Optional sticky action bar: <x-slot name="actions">...buttons...</x-slot> --}}
            @if (isset($actions) && ! $actions->isEmpty())
                <div class="sticky top-0 z-20 -mx-3 -mt-3 sm:-mx-6 sm:-mt-6 lg:-mx-8 lg:-mt-8 mb-4 sm:mb-6 px-3 sm:px-6 lg:px-8 py-2.5 bg-[#F4F5F7]/90 dark:bg-slate-900/90 backdrop-blur border-b border-slate-200 dark:border-slate-700 flex items-center justify-end gap-2">
                    {{ $actions }}
                </div>
            @endif

            <div class="max-w-[1600px] mx-auto w-full">
                {{ $slot }}
            </div>
        </main>
    </div>
</div>

{{-- ================= QUICK SEARCH ================= --}}
<div id="palette" class="hidden fixed inset-0 z-[70] items-start justify-center p-4 pt-[10vh] bg-slate-900/60 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Quick search">
    <div class="w-full max-w-lg bg-white dark:bg-slate-800 rounded-xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="flex items-center gap-3 px-4 border-b border-slate-200 dark:border-slate-700 text-slate-400">
            {!! $icon('search', 'w-4 h-4 shrink-0') !!}
            <input id="paletteInput" type="text" autocomplete="off" spellcheck="false" placeholder="Search pages and actions…"
                class="flex-1 min-w-0 py-3.5 bg-transparent outline-none text-sm text-slate-900 dark:text-white placeholder:text-slate-400">
            <kbd class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[10px] font-semibold">Esc</kbd>
        </div>
        <ul id="paletteList" role="listbox" class="max-h-[50vh] overflow-y-auto custom-scrollbar p-2"></ul>
    </div>
</div>

<script>
(function () {
    const API_BASE   = @json(url('/api/admin/notifications'));
    const ORDERS_URL = @json(url('/admin/orders'));
    const SITE_URL   = @json(url('/'));
    const PAGES      = {!! Js::from($paletteItems) !!};
    const BELL_ICON  = {!! Js::from($icon('bell', 'w-8 h-8 text-slate-200 dark:text-slate-700 mb-3')) !!};

    let notifications = {!! Js::from($notifications) !!};
    let unreadCount   = {{ (int) $unreadCount }};

    const $ = (id) => document.getElementById(id);
    const root = document.documentElement;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }
    function show(el, on, display) {
        el.classList.toggle('hidden', !on);
        if (display) el.classList.toggle(display, on);
    }

    /* ---------------- Theme: light / dark / system ---------------- */
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    const getPref = () => { try { return localStorage.getItem('theme') || 'system'; } catch (e) { return 'system'; } };

    function applyTheme() {
        const pref = getPref();
        const dark = pref === 'dark' || (pref === 'system' && mq.matches);
        root.classList.toggle('dark', dark);
        root.style.colorScheme = dark ? 'dark' : 'light';
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', dark ? '#0f172a' : '#F4F5F7');

        document.querySelectorAll('[data-theme-icon]').forEach(el => el.classList.toggle('hidden', el.dataset.themeIcon !== pref));
        document.querySelectorAll('[data-theme-opt]').forEach(btn => {
            const on = btn.dataset.themeOpt === pref;
            btn.querySelector('[data-check]').classList.toggle('hidden', !on);
        });
    }
    function setTheme(pref) {
        try { localStorage.setItem('theme', pref); } catch (e) {}
        applyTheme();
    }
    if (mq.addEventListener) mq.addEventListener('change', () => { if (getPref() === 'system') applyTheme(); });
    window.addEventListener('storage', (e) => { if (e.key === 'theme') applyTheme(); });
    document.querySelectorAll('[data-theme-opt]').forEach(btn => btn.addEventListener('click', () => {
        setTheme(btn.dataset.themeOpt);
        closeMenus();
    }));
    applyTheme();

    /* ---------------- Sidebar (mobile drawer + desktop collapse) ---------------- */
    const sidebar = $('sidebar');
    const overlay = $('mobileOverlay');
    const desktop = window.matchMedia('(min-width: 1024px)');
    let sidebarOpen = false;

    function syncInert() {
        // A closed mobile drawer is off-screen, so keep it out of the tab order and screen readers
        sidebar.inert = !desktop.matches && !sidebarOpen;
    }
    function setSidebar(open) {
        sidebarOpen = open;
        sidebar.classList.toggle('translate-x-0', open);
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
        syncInert();
        if (open) $('closeSidebarBtn').focus();
    }
    $('openSidebarBtn').addEventListener('click', () => setSidebar(true));
    $('closeSidebarBtn').addEventListener('click', () => setSidebar(false));
    overlay.addEventListener('click', () => setSidebar(false));
    sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
        if (!desktop.matches) setSidebar(false);
    }));
    desktop.addEventListener?.('change', () => { sidebarOpen = false; setSidebar(false); });
    syncInert();

    $('collapseBtn').addEventListener('click', () => {
        const collapsed = root.getAttribute('data-sb') === 'collapsed';
        if (collapsed) root.removeAttribute('data-sb'); else root.setAttribute('data-sb', 'collapsed');
        try { localStorage.setItem('sidebar', collapsed ? 'expanded' : 'collapsed'); } catch (e) {}
        $('collapseBtn').setAttribute('aria-label', collapsed ? 'Collapse sidebar' : 'Expand sidebar');
    });

    /* ---------------- Dropdown menus ---------------- */
    const menus = Array.from(document.querySelectorAll('[data-menu]')).map(w => ({
        wrap: w, btn: w.querySelector('[data-menu-btn]'), panel: w.querySelector('[data-menu-panel]'),
    }));
    function closeMenus(except) {
        menus.forEach(m => {
            if (m === except) return;
            m.panel.classList.add('hidden');
            m.btn.setAttribute('aria-expanded', 'false');
        });
    }
    menus.forEach(m => m.btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const opening = m.panel.classList.contains('hidden');
        closeMenus(m);
        m.panel.classList.toggle('hidden', !opening);
        m.btn.setAttribute('aria-expanded', String(opening));
        if (opening && m.wrap.id === 'notifWrap') fetchNotifications();
    }));
    document.addEventListener('mousedown', (e) => {
        menus.forEach(m => { if (!m.wrap.contains(e.target)) { m.panel.classList.add('hidden'); m.btn.setAttribute('aria-expanded', 'false'); } });
    });

    /* ---------------- Clock ---------------- */
    function updateClock() {
        $('liveClock').textContent = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    }
    updateClock();
    setInterval(updateClock, 10000);

    /* ---------------- Offline banner ---------------- */
    function updateOnline() { show($('offlineBar'), !navigator.onLine, 'flex'); }
    window.addEventListener('online', updateOnline);
    window.addEventListener('offline', updateOnline);
    updateOnline();

    /* ---------------- Notifications ---------------- */
    function apiFetch(path, method) {
        return fetch(API_BASE + path, {
            method: method || 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
            },
            credentials: 'same-origin',
        }).then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json().catch(() => ({}));
        });
    }

    function formatDate(iso) {
        const d = new Date(iso);
        if (isNaN(d)) return '';
        return d.toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    function renderNotifications() {
        const badge = $('notifBadge');
        badge.textContent = unreadCount > 9 ? '9+' : unreadCount;
        show(badge, unreadCount > 0, 'flex');
        show($('markAllBtn'), unreadCount > 0);

        const list = $('notifList');
        if (!notifications.length) {
            list.innerHTML = `<div class="p-10 text-center flex flex-col items-center">${BELL_ICON}<p class="text-slate-400 text-xs font-bold uppercase tracking-wider">You're all caught up!</p></div>`;
            return;
        }

        list.innerHTML = `<div class="divide-y divide-slate-100 dark:divide-slate-700/50">` + notifications.map(n => {
            const unread = !n.read_at;
            const d = n.data || {};
            return `
            <button type="button" data-notif="${esc(n.id)}" data-type="${esc(d.type || '')}"
                class="w-full text-left p-4 transition-colors hover:bg-slate-50 dark:hover:bg-slate-700/50 ${unread ? 'bg-indigo-50/40 dark:bg-indigo-500/10' : ''}">
                <div class="flex gap-3">
                    <div class="mt-1.5 w-2 h-2 rounded-full shrink-0 ${unread ? 'bg-[#f97316]' : 'bg-transparent'}"></div>
                    <div class="min-w-0">
                        <p class="text-xs ${unread ? 'font-bold text-[#1A1C4B] dark:text-white' : 'font-semibold text-slate-700 dark:text-slate-300'}">${esc(d.title)}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed line-clamp-2 font-medium">${esc(d.message)}</p>
                        <p class="text-[9px] text-slate-400 mt-2 uppercase font-bold tracking-widest tabular-nums">${esc(formatDate(n.created_at))}</p>
                    </div>
                </div>
            </button>`;
        }).join('') + `</div>`;
    }

    async function fetchNotifications() {
        try {
            const data = await apiFetch('');
            notifications = data.notifications || [];
            unreadCount = data.unread_count || 0;
            renderNotifications();
        } catch (err) {}
    }
    async function markAsRead(id, type) {
        try {
            await apiFetch(`/${encodeURIComponent(id)}/read`, 'POST');
            fetchNotifications();
            closeMenus();
            if (type === 'order') window.location.href = ORDERS_URL;
        } catch (err) {}
    }
    async function markAllAsRead() {
        try { await apiFetch('/read-all', 'POST'); fetchNotifications(); } catch (err) {}
    }

    $('markAllBtn').addEventListener('click', markAllAsRead);
    $('notifList').addEventListener('click', (e) => {
        const row = e.target.closest('[data-notif]');
        if (row) markAsRead(row.dataset.notif, row.dataset.type);
    });
    renderNotifications();
    setInterval(() => { if (!document.hidden && navigator.onLine) fetchNotifications(); }, 30000);

    /* ---------------- Quick search (Ctrl/Cmd + K) ---------------- */
    const palette = $('palette');
    const pInput = $('paletteInput');
    const pList = $('paletteList');
    const ACTIONS = [
        { label: 'Theme: Light',  group: 'Action', run: () => setTheme('light') },
        { label: 'Theme: Dark',   group: 'Action', run: () => setTheme('dark') },
        { label: 'Theme: System', group: 'Action', run: () => setTheme('system') },
        { label: 'View website',  group: 'Action', run: () => window.open(SITE_URL, '_blank', 'noopener') },
    ];
    const ALL = PAGES.concat(ACTIONS);
    let results = ALL;
    let idx = 0;

    const isMac = /Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent);
    $('kbdHint').textContent = isMac ? '⌘ K' : 'Ctrl K';

    function renderPalette() {
        const q = pInput.value.trim().toLowerCase();
        results = ALL.filter(i => !q || i.label.toLowerCase().includes(q) || i.group.toLowerCase().includes(q));
        if (idx >= results.length) idx = 0;

        pList.innerHTML = results.length
            ? results.map((it, i) => `
                <li role="presentation">
                    <button type="button" role="option" data-pi="${i}" aria-selected="${i === idx}"
                        class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm text-left text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 ${i === idx ? 'bg-slate-100 dark:bg-slate-700/60' : ''}">
                        <span class="truncate">${esc(it.label)}</span>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 shrink-0">${esc(it.group)}</span>
                    </button>
                </li>`).join('')
            : `<li class="px-3 py-8 text-center text-sm text-slate-400">No results</li>`;

        pList.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' });
    }
    function openPalette() {
        closeMenus();
        setSidebar(false);
        pInput.value = '';
        idx = 0;
        palette.classList.remove('hidden');
        palette.classList.add('flex');
        renderPalette();
        pInput.focus();
    }
    function closePalette() {
        palette.classList.add('hidden');
        palette.classList.remove('flex');
    }
    const paletteOpen = () => !palette.classList.contains('hidden');
    function runResult(i) {
        const it = results[i];
        if (!it) return;
        closePalette();
        if (it.url) window.location.href = it.url; else it.run();
    }

    $('searchBtn').addEventListener('click', openPalette);
    $('searchBtnMobile').addEventListener('click', openPalette);
    palette.addEventListener('mousedown', (e) => { if (e.target === palette) closePalette(); });
    pInput.addEventListener('input', () => { idx = 0; renderPalette(); });
    pList.addEventListener('click', (e) => {
        const b = e.target.closest('[data-pi]');
        if (b) runResult(parseInt(b.dataset.pi, 10));
    });
    pInput.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); if (results.length) { idx = (idx + 1) % results.length; renderPalette(); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (results.length) { idx = (idx - 1 + results.length) % results.length; renderPalette(); } }
        else if (e.key === 'Enter') { e.preventDefault(); runResult(idx); }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            paletteOpen() ? closePalette() : openPalette();
            return;
        }
        if (e.key === 'Escape') {
            if (paletteOpen()) { closePalette(); return; }
            closeMenus();
            setSidebar(false);
        }
    });
})();
</script>

</body>
</html>