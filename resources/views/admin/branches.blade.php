<x-layouts.admin title="Franchise & Branch Control | Admin">

@php
    /*
     |--------------------------------------------------------------------------
     | Initial data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Uses the query builder directly (no dependency on Eloquent relations) and only selects
     | the user columns the page needs, so password hashes never reach the browser.
     | The "Store Manager" of a branch is its user with role = 'admin'.
     */
    $branchRows = [];
    try {
        $branches = \Illuminate\Support\Facades\DB::table('branches')->orderByDesc('id')->get();

        $usersByBranch = collect();
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'branch_id')) {
            $usersByBranch = \Illuminate\Support\Facades\DB::table('users')
                ->whereNotNull('branch_id')
                ->select('id', 'name', 'email', 'phone', 'role', 'branch_id')
                ->orderBy('id')
                ->get()
                ->groupBy('branch_id');
        }

        $branchRows = $branches->map(function ($b) use ($usersByBranch) {
            $staff = $usersByBranch->get($b->id, collect());
            $owner = $staff->firstWhere('role', 'admin');

            return [
                'id'          => (int) $b->id,
                'name'        => $b->name ?? '',
                'code'        => $b->code ?? '',
                'phone'       => $b->phone ?? '',
                'email'       => $b->email ?? '',
                'tax_number'  => $b->tax_number ?? '',
                'address'     => $b->address ?? '',
                'is_active'   => (bool) ($b->is_active ?? true),
                'users_count' => $staff->count(),
                'owner'       => $owner ? ['name' => $owner->name, 'email' => $owner->email, 'phone' => $owner->phone] : null,
            ];
        })->values()->all();
    } catch (\Throwable $e) {
        \Log::error('Admin branches load failed: ' . $e->getMessage());
        $branchRows = [];
    }

    $input = 'w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 dark:text-white rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all disabled:opacity-50';
    $label = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2';
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-[70] max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4">
        <div id="toastIconSuccess" class="hidden text-emerald-600 dark:text-emerald-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" /><path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <div id="toastIconError" class="hidden text-red-600 dark:text-red-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200 whitespace-pre-line"></p>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Franchise &amp; Branch Control
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Deploy new locations and assign Store Managers.</p>
        </div>
        <button type="button" data-action="create" class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
            Deploy New Branch
        </button>
    </div>

    <!-- Branches Grid (rendered from inlined data) -->
    <div id="branchGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>

    <!-- Create/Edit Modal -->
    <div id="branchModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 rounded-md max-w-xl w-full p-5 sm:p-6 shadow-xl border border-slate-200 dark:border-slate-700 my-8">

            <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-200 dark:border-slate-700">
                <h2 id="modalTitle" class="text-base font-semibold text-slate-900 dark:text-white">Deploy New Branch</h2>
                <button type="button" data-action="close" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1" aria-label="Close">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <form id="branchForm" class="space-y-5">
                <input type="hidden" id="editingId" value="">

                <!-- SECTION 1: BRANCH DETAILS -->
                <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700 space-y-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Store Details
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="{{ $label }}">Branch Name</label>
                            <input type="text" id="name" required placeholder="e.g. Westlands Branch" class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Branch Code</label>
                            <input type="text" id="code" required placeholder="e.g. WST-01" class="{{ $input }} uppercase" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Phone</label>
                            <input type="text" id="phone" placeholder="+254..." class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Email</label>
                            <input type="email" id="email" placeholder="branch@example.com" class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">KRA Tax Number</label>
                            <input type="text" id="tax_number" placeholder="P05..." class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Location Address</label>
                            <input type="text" id="address" placeholder="Street Address" class="{{ $input }}" />
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: OWNER DETAILS -->
                <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700 space-y-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" stroke-linecap="round" stroke-linejoin="round" /><circle cx="12" cy="7" r="4" /></svg>
                        Store Manager Details
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="{{ $label }}">Manager Name</label>
                            <input type="text" id="owner_name" required class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Manager Phone</label>
                            <input type="text" id="owner_phone" required class="{{ $input }}" />
                        </div>
                        <div>
                            <label class="{{ $label }}">Login Email</label>
                            <input type="email" id="owner_email" required class="{{ $input }}" />
                        </div>
                        <div>
                            <label id="passwordLabel" class="{{ $label }}">Initial Password</label>
                            <input type="password" id="owner_password" required minlength="6" autocomplete="new-password" placeholder="Min 6 characters" class="{{ $input }}" />
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: ACTIVE STATUS (edit only) -->
                <div id="statusSection" class="hidden items-center justify-between bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Branch Operational Status</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Suspend branch to lock out all staff and prevent new orders.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="is_active" class="sr-only peer" checked />
                        <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <div class="pt-2 flex gap-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" data-action="close" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">Cancel</button>
                    <button type="submit" id="submitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50 flex items-center justify-center gap-2">
                        <span id="submitText">Deploy Branch &amp; Manager</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    // ---- Config -----------------------------------------------------------
    // Original client used '/admin/branches' on the API base. Adjust if your routes differ.
    const API_BASE = @json(url('/api/admin/branches'));

    // ---- State (seeded server-side) --------------------------------------
    let branches = {!! \Illuminate\Support\Js::from($branchRows) !!};
    let editingBranch = null;       // the branch being edited (null = creating)
    let submitting = false;
    let toastTimer = null;

    const $ = (id) => document.getElementById(id);

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // ---- Toast -----------------------------------------------------------
    function showToast(type, message) {
        const toast = $('toast');
        toast.className = `fixed top-6 right-6 z-[70] max-w-sm flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${
            type === 'success'
            ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
            : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'
        }`;
        $('toastIconSuccess').classList.toggle('hidden', type !== 'success');
        $('toastIconError').classList.toggle('hidden', type !== 'error');
        $('toastMessage').innerText = message;
        toast.classList.remove('hidden');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    // ---- API -------------------------------------------------------------
    async function apiFetch(path, method, body) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        };
        if (body) headers['Content-Type'] = 'application/json';

        let res;
        try {
            res = await fetch(API_BASE + path, { method, headers, credentials: 'same-origin', body: body ? JSON.stringify(body) : null });
        } catch (e) {
            throw new Error('Could not reach the server. Check your connection.');
        }

        let data = null;
        try { data = await res.json(); } catch (e) { /* non-JSON */ }

        if (!res.ok) {
            let msg = data?.message || `Request failed (${res.status}).`;
            if (data?.errors) msg = Object.values(data.errors).flat().join('\n');
            throw new Error(msg);
        }
        return data;
    }

    // ---- Rendering -------------------------------------------------------
    const ICON_BUILDING = '<svg class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>';

    function branchCard(b) {
        const suspended = !b.is_active;
        const owner = b.owner;

        return `
        <div class="bg-white dark:bg-slate-800 rounded-md p-5 border ${suspended ? 'border-red-200 dark:border-red-900/50' : 'border-slate-200 dark:border-slate-700'} flex flex-col justify-between shadow-sm relative">
            ${suspended ? `
            <div class="absolute top-4 right-4 bg-red-50 text-red-600 border border-red-200 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-sm">Suspended</div>` : ''}

            <div>
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <span class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600 px-2 py-0.5 rounded-sm text-[10px] font-semibold uppercase tracking-wider">${esc(b.code)}</span>
                        <h3 class="text-base font-semibold mt-2 ${suspended ? 'text-slate-400' : 'text-slate-900 dark:text-white'}">${esc(b.name)}</h3>
                    </div>
                </div>

                <div class="bg-slate-50 dark:bg-slate-900/40 rounded-sm p-3.5 border border-slate-200 dark:border-slate-700 mb-4">
                    <p class="text-[10px] uppercase font-semibold text-slate-500 mb-1 tracking-wider">Store Manager</p>
                    ${owner ? `
                    <div>
                        <p class="font-semibold text-xs text-slate-900 dark:text-white">${esc(owner.name)}</p>
                        <p class="text-xs text-slate-500 mt-0.5">${esc(owner.email)}</p>
                    </div>` : `
                    <p class="text-xs text-red-600 dark:text-red-400 font-medium">No Manager Assigned</p>`}
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-700/60 flex justify-between items-center text-xs">
                <span class="text-slate-500 font-medium">Total Staff: <strong class="text-slate-900 dark:text-white tabular-nums">${esc(b.users_count || 0)}</strong></span>

                <div class="flex items-center gap-1.5">
                    <button type="button" data-action="edit" data-id="${b.id}" title="Edit Branch" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 p-1.5 rounded-sm transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke-linecap="round" stroke-linejoin="round" /><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <button type="button" data-action="delete" data-id="${b.id}" title="Delete Branch" class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10 p-1.5 rounded-sm transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>
            </div>
        </div>`;
    }

    function renderBranches() {
        $('branchGrid').innerHTML = branches.length ? branches.map(branchCard).join('') : `
            <div class="col-span-full bg-white dark:bg-slate-800 rounded-md p-12 text-center border border-slate-200 dark:border-slate-700">
                ${ICON_BUILDING}
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">No branches deployed yet.</p>
            </div>`;
    }

    // ---- Modal -----------------------------------------------------------
    function openModal(branch) {
        $('branchForm').reset();
        editingBranch = branch || null;
        const owner = branch ? branch.owner : null;

        $('editingId').value = branch ? branch.id : '';
        $('modalTitle').innerText = branch ? 'Manage Branch & Owner' : 'Deploy New Branch';
        $('submitText').innerText = branch ? 'Save Changes' : 'Deploy Branch & Manager';

        if (branch) {
            $('name').value = branch.name || '';
            $('code').value = branch.code || '';
            $('phone').value = branch.phone || '';
            $('email').value = branch.email || '';
            $('tax_number').value = branch.tax_number || '';
            $('address').value = branch.address || '';
            $('is_active').checked = !!branch.is_active;
        }

        // Existing manager: name/phone are locked, only the login email / password can change.
        // No manager yet (or creating): all manager fields are open and a password is required.
        $('owner_name').value = owner ? owner.name : '';
        $('owner_phone').value = owner ? (owner.phone || '') : '';
        $('owner_email').value = owner ? owner.email : '';
        $('owner_name').disabled = !!owner;
        $('owner_phone').disabled = !!owner;
        $('owner_password').required = !owner;
        $('owner_password').placeholder = owner ? 'Leave blank to keep current' : 'Min 6 characters';
        $('passwordLabel').innerText = owner ? 'Reset Password (Optional)' : 'Initial Password';

        const status = $('statusSection');
        status.classList.toggle('hidden', !branch);
        status.classList.toggle('flex', !!branch);

        const m = $('branchModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeModal() {
        const m = $('branchModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    // ---- Submit ----------------------------------------------------------
    $('branchForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (submitting) return;

        const isEdit = !!editingBranch;
        const owner = editingBranch ? editingBranch.owner : null;

        const payload = {
            name: $('name').value,
            code: $('code').value.toUpperCase(),
            phone: $('phone').value,
            email: $('email').value,
            address: $('address').value,
            tax_number: $('tax_number').value,
            is_active: $('is_active').checked ? 1 : 0,
        };

        if (isEdit && owner) {
            // Existing manager: only send what changed
            const newEmail = $('owner_email').value;
            const newPassword = $('owner_password').value;
            if (newEmail !== owner.email) payload.owner_email = newEmail;
            if (newPassword) payload.owner_password = newPassword;
        } else {
            // Creating a branch, or giving an unmanaged branch its first manager
            payload.owner_name = $('owner_name').value;
            payload.owner_email = $('owner_email').value;
            payload.owner_phone = $('owner_phone').value;
            payload.owner_password = $('owner_password').value;
        }

        submitting = true;
        $('submitBtn').disabled = true;
        const original = $('submitText').innerText;
        $('submitText').innerText = 'Saving...';

        try {
            await apiFetch(isEdit ? `/${editingBranch.id}` : '', isEdit ? 'PUT' : 'POST', payload);
            showToast('success', isEdit ? 'Branch updated successfully.' : 'Branch deployed successfully.');
            closeModal();
            setTimeout(() => window.location.reload(), 1000);   // cards are server-rendered data: reload to refresh
        } catch (err) {
            showToast('error', err.message);
            $('submitText').innerText = original;
        } finally {
            submitting = false;
            $('submitBtn').disabled = false;
        }
    });

    // ---- Delete ----------------------------------------------------------
    async function deleteBranch(id) {
        if (!confirm('This will permanently delete this branch and lock out its owner. Are you sure?')) return;

        try {
            await apiFetch(`/${id}`, 'DELETE');
            showToast('success', 'Branch deleted successfully.');
            setTimeout(() => window.location.reload(), 1000);
        } catch (err) {
            showToast('error', err.message || 'Failed to delete branch.');
        }
    }

    // ---- Event wiring ----------------------------------------------------
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-action]');
        if (!el) return;
        const id = Number(el.dataset.id);

        switch (el.dataset.action) {
            case 'create': openModal(null); break;
            case 'edit': openModal(branches.find(b => b.id === id) || null); break;
            case 'delete': deleteBranch(id); break;
            case 'close': closeModal(); break;
        }
    });

    // ---- Boot (data already inlined – no loading state) ------------------
    renderBranches();
})();
</script>

</x-layouts.admin>