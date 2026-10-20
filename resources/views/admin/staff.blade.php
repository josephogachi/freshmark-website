<x-layouts.app title="Team Management | Admin">

@php

    /*
     |--------------------------------------------------------------------------
     | Current user + initial data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Replaces the React localStorage('admin_user') role lookup with the
     | authenticated session user. Assumes tables: users (id, name, email, phone,
     | role, branch_id, created_at) and branches (id, name, code). Adjust if needed.
     */
    $authUser = auth()->user();
    $currentUserRole = $authUser->role ?? 'staff';
    $isSuper = $currentUserRole === 'super_admin';

    $staff = [];
    $branches = [];
    try {
        $query = \Illuminate\Support\Facades\DB::table('users as u')
            ->leftJoin('branches as b', 'b.id', '=', 'u.branch_id')
            ->whereIn('u.role', ['super_admin', 'admin', 'frontdesk', 'staff'])
            ->select(
                'u.id', 'u.name', 'u.email', 'u.phone', 'u.role', 'u.branch_id', 'u.created_at',
                'b.name as branch_name', 'b.code as branch_code'
            )
            ->orderBy('u.id');

        // Store managers only see their own branch (super admins see everyone)
        if (!$isSuper) {
            $query->where('u.branch_id', $authUser->branch_id ?? 0);
        }

        $staff = $query->get()->map(fn ($u) => [
            'id'         => (int) $u->id,
            'name'       => $u->name,
            'email'      => $u->email,
            'phone'      => $u->phone,
            'role'       => $u->role,
            'branch_id'  => $u->branch_id ? (int) $u->branch_id : null,
            'branch'     => $u->branch_id ? ['id' => (int) $u->branch_id, 'name' => $u->branch_name, 'code' => $u->branch_code] : null,
            'created_at' => $u->created_at,
        ])->values()->all();

        if ($isSuper) {
            $branches = \Illuminate\Support\Facades\DB::table('branches')->select('id', 'name', 'code')->orderBy('name')->get()
                ->map(fn ($b) => ['id' => (int) $b->id, 'name' => $b->name, 'code' => $b->code])->values()->all();
        }
    } catch (\Throwable $e) {
        \Log::error('Admin staff load failed: ' . $e->getMessage());
        $staff = [];
        $branches = [];
    }

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
    $iconPaths = [
        'users'        => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
        'user-plus'    => '<path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>',
        'mail'         => '<path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
        'phone'        => '<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>',
        'map-pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>',
        'edit'         => '<path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>',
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
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    {{-- Toast host (unified notification toast) --}}
    <div id="toastHost"></div>

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('users', 'w-5 h-5 text-slate-500') !!}
                Team Management
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">
                {{ $isSuper ? 'Monitor all personnel across all branches.' : 'Manage staff accounts for your store.' }}
            </p>
        </div>
        <button type="button" id="openCreateBtn"
            class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap">
            {!! $icon('user-plus', 'w-4 h-4') !!}
            Add Staff Member
        </button>
    </div>

    {{-- Staff Grid (rendered from inlined data) --}}
    <div id="staffGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"></div>

    {{-- Create / Edit Modal --}}
    <div id="staffModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 rounded-md max-w-md w-full p-5 sm:p-6 shadow-xl border border-slate-200 dark:border-slate-700">

            <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-200 dark:border-slate-700">
                <h2 id="modalTitle" class="text-base font-semibold text-slate-900 dark:text-white">Add Staff Member</h2>
                <button type="button" data-action="close-modal" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1" aria-label="Close">
                    {!! $icon('x', 'w-5 h-5') !!}
                </button>
            </div>

            <form id="staffForm" class="space-y-4">
                <div>
                    <label class="{{ $labelClass }}">Full Name</label>
                    <input type="text" id="fName" required class="{{ $inputClass }}" placeholder="e.g. Jane Doe">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $labelClass }}">Email</label>
                        <input type="email" id="fEmail" required class="{{ $inputClass }}" placeholder="email@example.com">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Phone Number</label>
                        <input type="text" id="fPhone" required class="{{ $inputClass }}" placeholder="07...">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $labelClass }}">System Role</label>
                        <select id="fRole" required class="{{ $inputClass }}">
                            @if ($isSuper)
                                <option value="admin">Store Manager</option>
                            @endif
                            <option value="frontdesk">Frontdesk Receptionist</option>
                            <option value="staff">Operator / Rider (Staff)</option>
                        </select>
                    </div>

                    @if ($isSuper)
                        <div id="branchWrap">
                            <label class="{{ $labelClass }}">Assign Branch</label>
                            <select id="fBranch" class="{{ $inputClass }}">
                                <option value="">Select branch...</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b['id'] }}">{{ $b['name'] }} ({{ $b['code'] }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div>
                    <label id="pwLabel" class="{{ $labelClass }}">Initial Password</label>
                    <input type="password" id="fPassword" minlength="6" autocomplete="new-password" placeholder="Min 6 characters" class="{{ $inputClass }}">
                </div>

                <div class="pt-2 flex gap-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" data-action="close-modal" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Cancel</button>
                    <button type="submit" id="submitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50 flex items-center justify-center gap-2">
                        <span id="submitSpinner" class="hidden">{!! $spinner('w-4 h-4') !!}</span>
                        <span id="submitLabel">Add Member</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Original client called '/admin/staff' on the API base. Adjust if your routes differ.
    const API_BASE = @json(url('/api/admin/staff'));
    const CURRENT_ROLE = @json($currentUserRole);
    const IS_SUPER = CURRENT_ROLE === 'super_admin';
    const ICON_PATHS = {!! \Illuminate\Support\Js::from($iconPaths) !!};

    // ---- State (seeded server-side) --------------------------------------
    let staff = {!! \Illuminate\Support\Js::from($staff) !!};
    let editingId = null;
    let submitting = false;
    let toastTimer = null;

    const $ = (id) => document.getElementById(id);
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
        let payload = null;
        if (body) {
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

    function errorMessage(err, fallback) {
        if (err.status === 422 && err.data?.errors) {
            return Object.values(err.data.errors).flat().join('\n');
        }
        return err.data?.message || fallback;
    }

    async function fetchStaff() {
        try {
            const data = await apiFetch('');
            staff = Array.isArray(data) ? data : (data?.data || []);
            renderStaff();
        } catch (err) {
            showToast('error', 'Could not load staff data.');
        }
    }

    // ---- Rendering -------------------------------------------------------
    const BADGES = {
        super_admin: ['bg-purple-50 text-purple-700 border border-purple-200 dark:bg-purple-500/10 dark:text-purple-400 dark:border-purple-500/20', 'System Controller'],
        admin:       ['bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-400 dark:border-indigo-500/20', 'Store Manager'],
        frontdesk:   ['bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20', 'Frontdesk'],
        _default:    ['bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600', 'Staff'],
    };

    function roleBadge(role) {
        const [cls, label] = BADGES[role] || BADGES._default;
        return `<span class="${cls} px-2 py-0.5 rounded-sm text-[10px] font-semibold uppercase tracking-wider">${label}</span>`;
    }

    function staffCard(u) {
        return `
        <div class="bg-white dark:bg-slate-800 rounded-md p-5 border border-slate-200 dark:border-slate-700 flex flex-col justify-between shadow-sm">
            <div>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-sm bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-slate-700 dark:text-slate-200 font-semibold text-sm">${esc(String(u.name || '').substring(0, 2).toUpperCase())}</div>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white leading-tight">${esc(u.name)}</h3>
                            <div class="mt-1">${roleBadge(u.role)}</div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2 text-xs text-slate-600 dark:text-slate-300 py-3 border-t border-slate-100 dark:border-slate-700/60">
                    <p class="flex items-center gap-2 truncate">
                        ${svg('mail', 'w-3.5 h-3.5 shrink-0 text-slate-400')}
                        <span class="truncate">${esc(u.email)}</span>
                    </p>
                    ${u.phone ? `
                    <p class="flex items-center gap-2 tabular-nums">
                        ${svg('phone', 'w-3.5 h-3.5 shrink-0 text-slate-400')}
                        ${esc(u.phone)}
                    </p>` : ''}
                    ${u.branch ? `
                    <p class="flex items-center gap-2 text-indigo-600 dark:text-indigo-400 font-medium pt-1">
                        ${svg('map-pin', 'w-3.5 h-3.5 shrink-0')}
                        ${esc(u.branch.name)}
                    </p>` : ''}
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-700/60 flex gap-2">
                <button type="button" data-action="edit" data-id="${u.id}" class="flex-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-medium py-1.5 rounded-sm transition-colors flex items-center justify-center gap-1.5 shadow-sm">
                    ${svg('edit', 'w-3.5 h-3.5')} Edit
                </button>
                ${u.role !== 'super_admin' ? `
                <button type="button" data-action="delete" data-id="${u.id}" title="Remove Account" class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10 text-xs font-semibold py-1.5 px-3 rounded-sm transition-colors flex items-center gap-1.5">
                    ${svg('trash', 'w-3.5 h-3.5')} Delete
                </button>` : ''}
            </div>
        </div>`;
    }

    function renderStaff() {
        $('staffGrid').innerHTML = staff.length ? staff.map(staffCard).join('') : `
            <div class="col-span-full bg-white dark:bg-slate-800 rounded-md p-12 text-center border border-slate-200 dark:border-slate-700">
                ${svg('users', 'w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3')}
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">No team members found.</p>
            </div>`;
    }

    // ---- Modal -----------------------------------------------------------
    function setSubmitting(on) {
        submitting = on;
        $('submitBtn').disabled = on;
        $('submitSpinner').classList.toggle('hidden', !on);
        $('submitLabel').textContent = editingId !== null ? 'Save Changes' : 'Add Member';
    }

    function showModal(isEdit) {
        $('modalTitle').textContent = isEdit ? 'Edit Staff Profile' : 'Add Staff Member';
        $('pwLabel').textContent = isEdit ? 'Reset Password (Optional)' : 'Initial Password';
        $('fPassword').required = !isEdit;
        $('fPassword').placeholder = isEdit ? 'Leave blank to keep current' : 'Min 6 characters';

        // Branch can only be assigned on creation, and only by super admins
        const wrap = $('branchWrap');
        if (wrap) {
            wrap.classList.toggle('hidden', isEdit);
            $('fBranch').required = !isEdit;
        }

        setSubmitting(false);
        const m = $('staffModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeModal() {
        const m = $('staffModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    function resetRoleOptions() {
        document.querySelectorAll('#fRole option[data-temp]').forEach(o => o.remove());
    }

    function openCreate() {
        editingId = null;
        resetRoleOptions();
        $('fName').value = '';
        $('fEmail').value = '';
        $('fPhone').value = '';
        $('fPassword').value = '';
        if ($('fBranch')) $('fBranch').value = '';
        $('fRole').value = 'frontdesk';
        showModal(false);
    }

    function openEdit(id) {
        const u = staff.find(x => x.id === id);
        if (!u) return;
        editingId = id;
        resetRoleOptions();
        $('fName').value = u.name || '';
        $('fEmail').value = u.email || '';
        $('fPhone').value = u.phone || '';
        $('fPassword').value = '';
        if ($('fBranch')) $('fBranch').value = u.branch_id ? String(u.branch_id) : '';

        // If this person's role isn't selectable for the current user (e.g. admin / super_admin),
        // keep it as a temporary option so saving doesn't silently change it.
        const sel = $('fRole');
        if (!Array.from(sel.options).some(o => o.value === u.role)) {
            const opt = document.createElement('option');
            opt.value = u.role;
            opt.textContent = (BADGES[u.role] || BADGES._default)[1];
            opt.dataset.temp = '1';
            sel.appendChild(opt);
        }
        sel.value = u.role;
        showModal(true);
    }

    $('staffForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (submitting) return;

        const payload = {
            name: $('fName').value,
            email: $('fEmail').value,
            phone: $('fPhone').value,
            role: $('fRole').value,
        };
        const pw = $('fPassword').value;
        if (pw) payload.password = pw;
        if (IS_SUPER && editingId === null) payload.branch_id = $('fBranch').value;

        setSubmitting(true);
        try {
            if (editingId !== null) {
                await apiFetch('/' + editingId, { method: 'PUT', body: payload });
                showToast('success', 'Staff profile updated successfully.');
            } else {
                await apiFetch('', { method: 'POST', body: payload });
                showToast('success', 'Team member added successfully.');
            }
            closeModal();
            await fetchStaff();
        } catch (err) {
            showToast('error', errorMessage(err, 'Failed to save staff member.'));
        } finally {
            setSubmitting(false);
        }
    });

    // ---- Delete ----------------------------------------------------------
    async function deleteStaff(id) {
        const u = staff.find(x => x.id === id);
        if (!u) return;
        if (u.role === 'super_admin') {
            showToast('error', 'System Controllers cannot be deleted.');
            return;
        }
        if (!confirm(`Are you sure you want to remove ${u.name} from the system?`)) return;

        try {
            await apiFetch('/' + id, { method: 'DELETE' });
            showToast('success', 'Staff member removed successfully.');
            await fetchStaff();
        } catch (err) {
            showToast('error', errorMessage(err, 'Failed to remove staff.'));
        }
    }

    // ---- Event wiring ----------------------------------------------------
    $('openCreateBtn').addEventListener('click', openCreate);

    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action]');
        if (!el) return;
        const id = Number(el.dataset.id);
        switch (el.dataset.action) {
            case 'edit': openEdit(id); break;
            case 'delete': deleteStaff(id); break;
            case 'close-modal': closeModal(); break;
        }
    });

    // ---- Boot (data already inlined – no loading state) ------------------
    renderStaff();
})();
</script>

</x-layouts.app>