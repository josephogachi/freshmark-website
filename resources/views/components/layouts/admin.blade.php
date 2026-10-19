@props(['title' => 'Admin'])
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Js;

    /*
     |--------------------------------------------------------------------------
     | Current user (session auth replaces localStorage 'auth_token' / 'admin_user')
     |--------------------------------------------------------------------------
     */
    $user = auth()->user();
    $role = $user->role ?? 'staff';
    $userName = $user->name ?? 'User';
    $userInitials = strtoupper(mb_substr($userName, 0, 2)) ?: 'U';

    $roleNames = [
        'super_admin' => 'System Controller',
        'admin'       => 'Store Manager',
        'frontdesk'   => 'Frontdesk',
        'staff'       => 'Staff Member',
    ];
    $roleLabel = $roleNames[$role] ?? $role;

    $branchName = null;
    try {
        if (!empty($user->branch_id)) {
            $branchName = DB::table('branches')->where('id', $user->branch_id)->value('name');
        }
    } catch (\Throwable $e) {
        $branchName = null;
    }

    /*
     |--------------------------------------------------------------------------
     | Initial notifications (Laravel database notifications table)
     |--------------------------------------------------------------------------
     */
    $notifications = [];
    $unreadCount = 0;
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
        $unreadCount = 0;
    }

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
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
        'bell'          => '<path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/>',
        'log-out'       => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'          => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'x'             => '<path d="M18 6L6 18M6 6l12 12"/>',
    ];

    $icon = fn (string $name, string $class = 'w-4 h-4') =>
        '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$iconPaths[$name].'</svg>';

    /*
     |--------------------------------------------------------------------------
     | Navigation
     |--------------------------------------------------------------------------
     */
    $path = '/' . trim(request()->path(), '/');   // '/' for root, '/admin/orders' etc.
    $isManager = in_array($role, ['admin', 'super_admin'], true);

    $sections = [
        [
            'label' => 'Daily Operations',
            'show'  => true,
            'items' => [
                ['/admin',                 'home',          'Overview',           true],
                ['/admin/orders',          'shopping-cart', 'POS Checkout',       true],
                ['/admin/orders/tracking', 'file-text',     'Order Tracking',     false],
                ['/admin/messages',        'mail',          'Contact Messages',   false],
            ],
        ],
        [
            'label' => 'Management',
            'show'  => $isManager,
            'items' => [
                ['/admin/reports',    'bar-chart', 'Reports & Analytics',    false],
                ['/admin/customers',  'users',     'Customers (CRM)',        false],
                ['/admin/reviews',    'star',      'Customer Reviews',       false],
                ['/admin/operations', 'activity',  'Finance & Operations',   false],
                ['/admin/services',   'layers',    'Services & Pricing',     false],
                ['/admin/staff',      'users',     'Team & Staff',           false],
                ['/admin/settings',   'settings',  'Website CMS',            false],
                ['/admin/newsletter', 'mail',      'Newsletter Subscribers', false],
            ],
        ],
        [
            'label' => 'System Access',
            'show'  => $role === 'super_admin',
            'items' => [
                ['/admin/branches', 'building', 'Manage Branches', false],
            ],
        ],
    ];

    $pageHeading = str_replace('-', ' ', last(request()->segments()) ?: 'Dashboard');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>

    {{-- Apply saved / system theme before first paint (prevents a light-mode flash) --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">

<div class="min-h-screen bg-[#F4F5F7] dark:bg-slate-900 flex font-sans text-slate-900 dark:text-slate-100 transition-colors duration-200">

    {{-- Mobile Overlay --}}
    <div id="mobileOverlay" class="hidden fixed inset-0 bg-slate-900/60 z-40 lg:hidden backdrop-blur-sm"></div>

    {{-- Sidebar --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-800 flex flex-col border-r border-slate-200 dark:border-slate-700 transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static shadow-xl lg:shadow-none -translate-x-full">

        {{-- Logo --}}
        <div class="h-16 shrink-0 flex items-center justify-between px-6 font-bold text-lg tracking-tight border-b border-slate-200 dark:border-slate-700">
            <span class="text-[#1A1C4B] dark:text-white">FreshMark<span class="text-[#f97316]">.</span></span>
            <button type="button" id="closeSidebarBtn" class="lg:hidden text-slate-400 hover:text-[#f97316] transition-colors" aria-label="Close menu">
                {!! $icon('x', 'w-5 h-5') !!}
            </button>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto custom-scrollbar">
            @foreach ($sections as $idx => $section)
                @continue(!$section['show'])

                <div class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-3 px-4 {{ $idx > 0 ? 'mt-6 pt-4 border-t border-slate-100 dark:border-slate-700/60' : '' }}">{{ $section['label'] }}</div>

                @foreach ($section['items'] as [$href, $iconName, $label, $exact])
                    @php $active = $exact ? $path === $href : str_contains($path, $href); @endphp
                    <a href="{{ url($href) }}"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-md text-xs font-semibold transition-all duration-200 group relative {{ $active
                            ? 'bg-[#1A1C4B] text-white shadow-md dark:bg-slate-700'
                            : 'text-slate-600 dark:text-slate-400 hover:bg-[#1A1C4B]/5 dark:hover:bg-slate-700/50 hover:text-[#1A1C4B] dark:hover:text-white' }}">
                        {!! $icon($iconName, 'w-4 h-4 transition-colors ' . ($active ? 'text-[#f97316]' : 'group-hover:text-[#f97316]')) !!}
                        {{ $label }}
                    </a>
                @endforeach
            @endforeach
        </nav>

        {{-- Profile & Logout --}}
        <div class="shrink-0 p-4 border-t border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/80">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-9 w-9 rounded-sm bg-[#1A1C4B] dark:bg-slate-700 border border-[#1A1C4B]/10 flex items-center justify-center text-white font-bold text-xs shadow-sm relative overflow-hidden shrink-0">
                        <div class="absolute inset-0 bg-[#f97316] opacity-10"></div>
                        <span class="relative z-10">{{ $userInitials }}</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="text-xs font-bold text-[#1A1C4B] dark:text-white truncate max-w-[110px]">{{ $userName }}</span>
                        <span class="text-[10px] font-semibold text-[#f97316] uppercase tracking-wider truncate max-w-[110px]">{{ $roleLabel }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" title="Sign out"
                        class="p-2 text-slate-400 hover:text-white hover:bg-red-500 dark:hover:bg-red-600 rounded-sm transition-all border border-transparent hover:border-red-600 dark:hover:border-red-500 shadow-sm hover:shadow-md bg-white dark:bg-slate-800 dark:border-slate-700">
                        {!! $icon('log-out', 'w-4 h-4') !!}
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden relative">

        {{-- Topbar --}}
        <header class="h-16 bg-white/90 dark:bg-slate-800/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-700 flex items-center justify-between px-4 lg:px-6 z-30 shrink-0">

            <div class="flex items-center gap-3">
                <button type="button" id="openSidebarBtn" class="lg:hidden p-2 -ml-2 text-slate-500 hover:text-[#f97316] transition-colors" aria-label="Open menu">
                    {!! $icon('menu', 'w-5 h-5') !!}
                </button>
                <div>
                    <h1 class="text-[#1A1C4B] dark:text-white font-bold capitalize text-sm tracking-tight hidden sm:block">{{ $pageHeading }}</h1>
                    @if ($branchName)
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 hidden sm:block uppercase tracking-wider">{{ $branchName }}</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">

                <div id="liveClock" class="hidden md:flex items-center text-[11px] font-bold text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900 px-3 py-1.5 rounded-sm border border-slate-200 dark:border-slate-700 tabular-nums shadow-inner uppercase tracking-wider min-w-[84px] justify-center"></div>

                <div class="flex items-center gap-1">
                    {{-- Theme toggle (icon swaps via the dark class, no JS state needed) --}}
                    <button type="button" id="themeToggle" title="Toggle Theme"
                        class="p-2 text-slate-400 hover:bg-[#1A1C4B]/5 dark:hover:bg-slate-700 hover:text-[#f97316] rounded-sm transition-colors">
                        {!! $icon('moon', 'w-4 h-4 dark:hidden') !!}
                        {!! $icon('sun', 'w-4 h-4 hidden dark:block') !!}
                    </button>

                    {{-- Notifications --}}
                    <div class="relative" id="notifWrap">
                        <button type="button" id="notifToggle" title="Notifications"
                            class="p-2 text-slate-400 hover:bg-[#1A1C4B]/5 dark:hover:bg-slate-700 hover:text-[#f97316] rounded-sm transition-colors relative">
                            <span id="notifBadge" class="hidden absolute top-1 right-1 w-3.5 h-3.5 bg-[#f97316] text-white text-[9px] font-bold items-center justify-center rounded-sm tabular-nums shadow-sm border border-white dark:border-slate-800"></span>
                            {!! $icon('bell', 'w-4 h-4') !!}
                        </button>

                        <div id="notifPanel" class="hidden absolute right-0 mt-3 w-80 sm:w-96 bg-white dark:bg-slate-800 rounded-md shadow-2xl border border-slate-200 dark:border-slate-700 z-50 overflow-hidden animate-in fade-in slide-in-from-top-2 duration-200">
                            <div class="p-3.5 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center bg-slate-50 dark:bg-slate-900/40">
                                <h3 class="font-bold text-[#1A1C4B] dark:text-white text-xs">Alerts &amp; Notifications</h3>
                                <button type="button" id="markAllBtn" class="hidden text-[10px] uppercase tracking-wider font-bold text-[#f97316] hover:text-[#ea580c] transition-colors">Mark all read</button>
                            </div>
                            <div id="notifList" class="max-h-[60vh] overflow-y-auto custom-scrollbar"></div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-[#F4F5F7] dark:bg-slate-900 custom-scrollbar">
            <div class="max-w-[1600px] mx-auto w-full">
                {{ $slot }}
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Original client used '/admin/notifications' on the API base. Adjust if your routes differ.
    const API_BASE = @json(url('/api/admin/notifications'));
    const ORDERS_URL = @json(url('/admin/orders'));
    const BELL_ICON = {!! Js::from($icon('bell', 'w-8 h-8 text-slate-200 dark:text-slate-700 mb-3')) !!};

    let notifications = {!! Js::from($notifications) !!};
    let unreadCount = {{ (int) $unreadCount }};

    const $ = (id) => document.getElementById(id);

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // ---- Mobile sidebar ---------------------------------------------------
    const sidebar = $('sidebar');
    const overlay = $('mobileOverlay');
    function setSidebar(open) {
        sidebar.classList.toggle('translate-x-0', open);
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
    }
    $('openSidebarBtn').addEventListener('click', () => setSidebar(true));
    $('closeSidebarBtn').addEventListener('click', () => setSidebar(false));
    overlay.addEventListener('click', () => setSidebar(false));

    // ---- Theme ------------------------------------------------------------
    $('themeToggle').addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) { /* storage blocked */ }
    });

    // ---- Live clock -------------------------------------------------------
    function updateClock() {
        $('liveClock').textContent = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    }
    updateClock();
    setInterval(updateClock, 10000);

    // ---- Notifications ----------------------------------------------------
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
        badge.classList.toggle('hidden', unreadCount <= 0);
        badge.classList.toggle('flex', unreadCount > 0);
        $('markAllBtn').classList.toggle('hidden', unreadCount <= 0);

        const list = $('notifList');
        if (!notifications.length) {
            list.innerHTML = `
                <div class="p-8 text-center flex flex-col items-center">
                    ${BELL_ICON}
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">You're all caught up!</p>
                </div>`;
            return;
        }

        list.innerHTML = `<div class="divide-y divide-slate-100 dark:divide-slate-700/50">` + notifications.map(n => {
            const unread = !n.read_at;
            const d = n.data || {};
            return `
            <div data-notif="${esc(n.id)}" data-type="${esc(d.type || '')}"
                class="p-4 cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-slate-700/50 ${unread ? 'bg-indigo-50/30 dark:bg-[#1A1C4B]/20' : ''}">
                <div class="flex gap-3">
                    <div class="mt-1.5 w-2 h-2 rounded-full shrink-0 shadow-sm ${unread ? 'bg-[#f97316]' : 'bg-transparent'}"></div>
                    <div class="min-w-0">
                        <p class="text-xs ${unread ? 'font-bold text-[#1A1C4B] dark:text-white' : 'font-semibold text-slate-700 dark:text-slate-300'}">${esc(d.title)}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed line-clamp-2 font-medium">${esc(d.message)}</p>
                        <p class="text-[9px] text-slate-400 mt-2 uppercase font-bold tracking-widest tabular-nums">${esc(formatDate(n.created_at))}</p>
                    </div>
                </div>
            </div>`;
        }).join('') + `</div>`;
    }

    async function fetchNotifications() {
        try {
            const data = await apiFetch('');
            notifications = data.notifications || [];
            unreadCount = data.unread_count || 0;
            renderNotifications();
        } catch (err) {
            console.error('Failed to fetch notifications');
        }
    }

    async function markAsRead(id, type) {
        try {
            await apiFetch(`/${encodeURIComponent(id)}/read`, 'POST');
            fetchNotifications();
            closePanel();
            if (type === 'order') window.location.href = ORDERS_URL;
        } catch (err) {
            console.error(err);
        }
    }

    async function markAllAsRead() {
        try {
            await apiFetch('/read-all', 'POST');
            fetchNotifications();
        } catch (err) {
            console.error(err);
        }
    }

    const panel = $('notifPanel');
    function closePanel() { panel.classList.add('hidden'); }

    $('notifToggle').addEventListener('click', () => {
        const opening = panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !opening);
        if (opening) fetchNotifications();
    });

    $('markAllBtn').addEventListener('click', markAllAsRead);

    $('notifList').addEventListener('click', (e) => {
        const row = e.target.closest('[data-notif]');
        if (row) markAsRead(row.dataset.notif, row.dataset.type);
    });

    // Close when clicking outside
    document.addEventListener('mousedown', (e) => {
        if (!$('notifWrap').contains(e.target)) closePanel();
    });

    // ---- Boot (initial data already inlined) + 30s polling ---------------
    renderNotifications();
    setInterval(() => { if (!document.hidden) fetchNotifications(); }, 30000);
})();
</script>

</body>
</html>