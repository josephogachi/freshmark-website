<x-layouts.app title="Franchise & Branch Control | Admin">

@php
    // Robust data fetching: Attempts to use Eloquent relations first, falls back to DB Query Builder
    try {
        $branches = \App\Models\Branch::with('users')->withCount('users')->orderBy('created_at', 'desc')->get();
    } catch (\Exception $e) {
        $branches = \Illuminate\Support\Facades\DB::table('branches')->orderBy('created_at', 'desc')->get();$branchUsers = \Illuminate\Support\Facades\Schema::hasColumn('users', 'branch_id') 
            ? \Illuminate\Support\Facades\DB::table('users')->whereNotNull('branch_id')->get()->groupBy('branch_id')
            : collect([]);
            
        foreach($branches as $branch) {$branch->users = collect($branchUsers->get($branch->id, []));
            $branch->users_count =$branch->users->count();
        }
    }
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">
    
    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4">
        <div id="toastIconSuccess" class="hidden text-emerald-600 dark:text-emerald-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" /><path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <div id="toastIconError" class="hidden text-red-600 dark:text-red-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200"></p>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Franchise & Branch Control
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Deploy new locations and assign Store Managers.</p>
        </div>
        <button onclick="openModal('create')" class="bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2 px-4 rounded-sm text-sm transition-colors shadow-sm flex items-center gap-2 whitespace-nowrap">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
            Deploy New Branch
        </button>
    </div>

    <!-- Branches Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @if($branches->isEmpty())
            <div class="col-span-full bg-white dark:bg-slate-800 rounded-md p-12 text-center border border-slate-200 dark:border-slate-700">
                <svg class="w-10 h-10 mx-auto text-slate-300 dark:text-slate-600 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">No branches deployed yet.</p>
            </div>
        @else
            @foreach($branches as$branch)
                @php
                    $owner =$branch->users->first();
                    $isSuspended = !$branch->is_active;
                @endphp
                <div class="bg-white dark:bg-slate-800 rounded-md p-5 border {{ $isSuspended ? 'border-red-200 dark:border-red-900/50' : 'border-slate-200 dark:border-slate-700' }} flex flex-col justify-between shadow-sm relative">
                    
                    @if($isSuspended)
                        <div class="absolute top-4 right-4 bg-red-50 text-red-600 border border-red-200 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-sm">
                            Suspended
                        </div>
                    @endif

                    <div>
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <span class="bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600 px-2 py-0.5 rounded-sm text-[10px] font-semibold uppercase tracking-wider">
                                    {{ $branch->code }}
                                </span>
                                <h3 class="text-base font-semibold mt-2 {{ $isSuspended ? 'text-slate-400' : 'text-slate-900 dark:text-white' }}">
                                    {{ $branch->name }}
                                </h3>
                            </div>
                        </div>

                        <!-- Owner Info Box -->
                        <div class="bg-slate-50 dark:bg-slate-900/40 rounded-sm p-3.5 border border-slate-200 dark:border-slate-700 mb-4">
                            <p class="text-[10px] uppercase font-semibold text-slate-500 mb-1 tracking-wider">Store Manager</p>
                            @if($owner)
                                <div>
                                    <p class="font-semibold text-xs text-slate-900 dark:text-white">{{ $owner->name }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $owner->email }}</p>
                                </div>
                            @else
                                <p class="text-xs text-red-600 dark:text-red-400 font-medium">No Manager Assigned</p>
                            @endif
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/60 flex justify-between items-center text-xs">
                        <span class="text-slate-500 font-medium">Total Staff: <strong class="text-slate-900 dark:text-white tabular-nums">{{ $branch->users_count ?? 0 }}</strong></span>
                        
                        <div class="flex items-center gap-1.5">
                            <button onclick='openModal("edit", @json($branch))' class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 p-1.5 rounded-sm transition-colors shadow-sm" title="Edit Branch">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke-linecap="round" stroke-linejoin="round" /><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </button>
                            <button onclick="handleDelete({{ $branch->id }})" class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 p-1.5 rounded-sm transition-colors shadow-sm" title="Delete Branch">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <!-- Create/Edit Modal -->
    <div id="branchModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto animate-in fade-in">
        <div class="bg-white dark:bg-slate-800 rounded-md max-w-xl w-full p-5 sm:p-6 shadow-xl border border-slate-200 dark:border-slate-700 my-8">
            
            <div class="flex justify-between items-center pb-4 mb-4 border-b border-slate-200 dark:border-slate-700">
                <h2 id="modalTitle" class="text-base font-semibold text-slate-900 dark:text-white">Deploy New Branch</h2>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors p-1">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <form id="branchForm" onsubmit="handleSubmit(event)" class="space-y-5">
                <input type="hidden" id="editingId" name="id" value="">
                
                <!-- SECTION 1: BRANCH DETAILS -->
                <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700 space-y-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="2" width="16" height="20" rx="2" ry="2" /><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Store Details
                    </h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Branch Name</label>
                            <input type="text" id="name" name="name" required placeholder="e.g. Westlands Branch" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Branch Code</label>
                            <input type="text" id="code" name="code" required placeholder="e.g. WST-01" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all uppercase" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Phone</label>
                            <input type="text" id="phone" name="phone" placeholder="+254..." class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Email</label>
                            <input type="email" id="email" name="email" placeholder="branch@example.com" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">KRA Tax Number</label>
                            <input type="text" id="tax_number" name="tax_number" placeholder="P05..." class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Location Address</label>
                            <input type="text" id="address" name="address" placeholder="Street Address" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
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
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Manager Name</label>
                            <input type="text" id="owner_name" name="owner_name" required class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all disabled:opacity-50" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Manager Phone</label>
                            <input type="text" id="owner_phone" name="owner_phone" required class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all disabled:opacity-50" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Login Email</label>
                            <input type="email" id="owner_email" name="owner_email" required class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                        <div>
                            <label id="passwordLabel" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Initial Password
                            </label>
                            <input type="text" id="owner_password" name="owner_password" required minlength="6" placeholder="Min 6 characters" class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm p-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400 transition-all" />
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: SUBSCRIPTION / ACTIVE STATUS -->
                <div id="statusSection" class="hidden flex items-center justify-between bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Branch Operational Status</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Suspend branch to lock out all staff and prevent new orders.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="is_active" name="is_active" class="sr-only peer" checked />
                        <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <div class="pt-2 flex gap-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" onclick="closeModal()" class="flex-1 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium py-2.5 rounded-sm text-sm hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" id="submitBtn" class="flex-1 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-medium py-2.5 rounded-sm text-sm transition-colors shadow-sm disabled:opacity-50 flex items-center justify-center gap-2">
                        <span id="submitText">Deploy Branch & Manager</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Configs
    const API_BASE = '/api/admin/branches'; // Adjust this to match your actual API route base
    let originalOwnerEmail = '';

    // Elements
    const modal = document.getElementById('branchModal');
    const form = document.getElementById('branchForm');
    const modalTitle = document.getElementById('modalTitle');
    const passwordLabel = document.getElementById('passwordLabel');
    const statusSection = document.getElementById('statusSection');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');

    // Toast Notification
    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');
        const msgEl = document.getElementById('toastMessage');

        toast.className = `fixed top-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${
            type === 'success' 
            ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400' 
            : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'
        }`;
        
        iconSuccess.classList.toggle('hidden', type !== 'success');
        iconError.classList.toggle('hidden', type !== 'error');
        msgEl.innerText = message;
        toast.classList.remove('hidden');

        setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    // Modal Control
    window.openModal = function(mode, branch = null) {
        form.reset();
        
        if (mode === 'create') {
            document.getElementById('editingId').value = '';
            modalTitle.innerText = 'Deploy New Branch';
            submitText.innerText = 'Deploy Branch & Manager';
            
            // Adjust fields for creation
            document.getElementById('owner_name').disabled = false;
            document.getElementById('owner_phone').disabled = false;
            document.getElementById('owner_password').required = true;
            document.getElementById('owner_password').placeholder = 'Min 6 characters';
            passwordLabel.innerText = 'Initial Password';
            
            statusSection.classList.add('hidden');
        } else {
            document.getElementById('editingId').value = branch.id;
            modalTitle.innerText = 'Manage Branch & Owner';
            submitText.innerText = 'Save Changes';
            
            // Populate branch fields
            document.getElementById('name').value = branch.name;
            document.getElementById('code').value = branch.code;
            document.getElementById('phone').value = branch.phone || '';
            document.getElementById('email').value = branch.email || '';
            document.getElementById('tax_number').value = branch.tax_number || '';
            document.getElementById('address').value = branch.address || '';
            document.getElementById('is_active').checked = branch.is_active;
            
            // Populate owner fields
            const owner = branch.users && branch.users.length > 0 ? branch.users[0] : null;
            originalOwnerEmail = owner ? owner.email : '';
            
            document.getElementById('owner_name').value = owner ? owner.name : '';
            document.getElementById('owner_name').disabled = !!owner;
            
            document.getElementById('owner_phone').value = owner ? owner.phone : '';
            document.getElementById('owner_phone').disabled = !!owner;
            
            document.getElementById('owner_email').value = owner ? owner.email : '';
            
            document.getElementById('owner_password').required = false;
            document.getElementById('owner_password').placeholder = 'Leave blank to keep current';
            passwordLabel.innerText = 'Reset Password (Optional)';
            
            statusSection.classList.remove('hidden');
        }
        
        modal.classList.remove('hidden');
    }

    window.closeModal = function() {
        modal.classList.add('hidden');
    }

    // Form Submission
    window.handleSubmit = async function(e) {
        e.preventDefault();
        submitBtn.disabled = true;
        const originalText = submitText.innerText;
        submitText.innerText = 'Saving...';

        const id = document.getElementById('editingId').value;
        const isEdit = !!id;
        const url = isEdit ? `${API_BASE}/${id}` : API_BASE;
        const method = isEdit ? 'PUT' : 'POST';

        // Gather Payload
        const payload = {
            name: document.getElementById('name').value,
            code: document.getElementById('code').value.toUpperCase(),
            phone: document.getElementById('phone').value,
            email: document.getElementById('email').value,
            address: document.getElementById('address').value,
            tax_number: document.getElementById('tax_number').value,
            is_active: document.getElementById('is_active').checked ? 1 : 0
        };

        if (isEdit) {
            const newEmail = document.getElementById('owner_email').value;
            const newPassword = document.getElementById('owner_password').value;
            if (newEmail !== originalOwnerEmail) payload.owner_email = newEmail;
            if (newPassword) payload.owner_password = newPassword;
        } else {
            payload.owner_name = document.getElementById('owner_name').value;
            payload.owner_email = document.getElementById('owner_email').value;
            payload.owner_phone = document.getElementById('owner_phone').value;
            payload.owner_password = document.getElementById('owner_password').value;
        }

        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                const data = await response.json();
                throw new Error(data.message || 'Failed to save branch.');
            }

            showToast('success', isEdit ? 'Branch updated successfully.' : 'Branch deployed successfully.');
            closeModal();
            setTimeout(() => window.location.reload(), 1000);
        } catch (err) {
            showToast('error', err.message);
            submitBtn.disabled = false;
            submitText.innerText = originalText;
        }
    }

    // Deletion
    window.handleDelete = async function(id) {
        if (!confirm('This will permanently delete this branch and lock out its owner. Are you sure?')) return;
        
        try {
            const response = await fetch(`${API_BASE}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) throw new Error('Failed to delete branch.');
            
            showToast('success', 'Branch deleted successfully.');
            setTimeout(() => window.location.reload(), 1000);
        } catch (err) {
            showToast('error', err.message);
        }
    }
</script>

</x-layouts.app>