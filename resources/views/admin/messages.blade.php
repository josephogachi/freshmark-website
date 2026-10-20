<x-layouts.admin title="Contact Inquiries & Messages | Admin">

@php
    try {
        $messages = \Illuminate\Support\Facades\DB::table('contact_messages')
            ->orderBy('created_at', 'desc')
            ->get();
    } catch (\Throwable $e) {
        \Log::error('Contact messages load failed: ' . $e->getMessage());
        $messages = collect([]);
    }

    $unreadCount = $messages->whereNull('read_at')->count();
@endphp

<div class="w-full flex flex-col gap-6 bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    <!-- Unified Notification Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-[70] flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4">
        <div id="toastIconSuccess" class="hidden text-emerald-600 dark:text-emerald-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M22 11.08V12a10 10 0 11-5.93-9.14" stroke-linecap="round" stroke-linejoin="round" /><path d="M22 4L12 14.01l-3-3" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <div id="toastIconError" class="hidden text-red-600 dark:text-red-400">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </div>
        <p id="toastMessage" class="text-sm font-medium text-slate-800 dark:text-slate-200"></p>
    </div>

    <!-- Header Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Inquiries</p>
                <p id="totalCountEl" class="text-2xl font-semibold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $messages->count() }}</p>
            </div>
            <div class="p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-sm text-slate-600 dark:text-slate-300">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12" stroke-linecap="round" stroke-linejoin="round" /><path d="M5.45 5.11L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.45-6.89A2 2 0 0016.76 4H7.24a2 2 0 00-1.79 1.11z" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Unread Messages</p>
                <p id="unreadCountEl" class="text-2xl font-semibold text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">{{ $unreadCount }}</p>
            </div>
            <div class="p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-sm text-indigo-600 dark:text-indigo-400">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 8l7.89 5.26a2 2 0 002 20L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
        </div>
    </div>

    <!-- Messages Table & Viewer Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left List -->
        <div id="inboxListCol" class="lg:col-span-5 bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col">
            <div class="p-4 border-b border-slate-200 dark:border-slate-700 font-semibold text-sm text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40">
                Inbox
            </div>
            <div id="inboxItemsList" class="divide-y divide-slate-100 dark:divide-slate-700/50 overflow-y-auto max-h-[600px] custom-scrollbar flex-1">
                <!-- Javascript populates items dynamically -->
            </div>
        </div>

        <!-- Right Details View -->
        <div id="messageDetailCol" class="hidden lg:col-span-7 bg-white dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 p-5 sm:p-6 lg:flex flex-col justify-between items-center min-h-[400px]">

            <!-- Empty State -->
            <div id="emptyDetailState" class="text-center text-slate-400 p-8 my-auto">
                <svg class="w-10 h-10 mx-auto mb-3 opacity-40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 8l7.89 5.26a2 2 0 002 20L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                <p class="text-sm font-medium text-slate-500">Select a message from the inbox to read it.</p>
            </div>

            <!-- Active Message View -->
            <div id="activeDetailView" class="hidden space-y-6 w-full">
                <div class="flex justify-between items-start border-b border-slate-200 dark:border-slate-700 pb-4">
                    <div>
                        <button onclick="clearSelectionMobile()" class="lg:hidden text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M19 12H5M12 19l-7-7 7-7" stroke-linecap="round" stroke-linejoin="round" /></svg> Back to Inbox
                        </button>
                        <h3 id="detailSubject" class="text-lg font-semibold text-slate-900 dark:text-white"></h3>
                        <p id="detailDate" class="text-xs text-slate-500 mt-1"></p>
                    </div>
                    <button
                        onclick="handleDeleteSelected()"
                        class="bg-white border border-red-200 text-red-600 hover:bg-red-50 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10 text-xs font-semibold px-3 py-2 rounded-sm transition-colors flex items-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" stroke-linecap="round" stroke-linejoin="round" /></svg> Delete
                    </button>
                </div>

                <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-sm border border-slate-200 dark:border-slate-700 space-y-2 text-sm">
                    <p><strong class="text-slate-500 text-[10px] uppercase tracking-wider block">From:</strong> <span id="detailName" class="font-medium text-slate-900 dark:text-white"></span> (<span id="detailEmail"></span>)</p>
                    <p id="detailPhoneContainer" class="hidden"><strong class="text-slate-500 text-[10px] uppercase tracking-wider block">Phone:</strong> <span id="detailPhone" class="font-medium text-slate-900 dark:text-white"></span></p>
                </div>

                <div>
                    <strong class="text-slate-500 text-[10px] uppercase tracking-wider block mb-2">Message:</strong>
                    <p id="detailBody" class="text-slate-700 dark:text-slate-300 text-sm leading-relaxed whitespace-pre-wrap bg-white dark:bg-slate-900 p-4 border border-slate-200 dark:border-slate-700 rounded-sm">
                    </p>
                </div>
            </div>

        </div>

    </div>
</div>

<script>
    let messages = @json($messages);
    let selectedId = null;
    let toastTimer = null;

    function apiHeaders() {
        return {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        };
    }

    // Escape user-submitted text before injecting into HTML
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    function showToast(type, message) {
        const toast = document.getElementById('toast');
        const msgEl = document.getElementById('toastMessage');
        const iconSuccess = document.getElementById('toastIconSuccess');
        const iconError = document.getElementById('toastIconError');

        toast.className = `fixed top-6 right-6 z-[70] flex items-center gap-3 px-4 py-3 rounded-md shadow-lg border animate-in fade-in slide-in-from-top-4 ${
            type === 'success'
            ? 'bg-white border-emerald-200 text-emerald-800 dark:bg-slate-800 dark:border-emerald-500/30 dark:text-emerald-400'
            : 'bg-white border-red-200 text-red-800 dark:bg-slate-800 dark:border-red-500/30 dark:text-red-400'
        }`;

        iconSuccess.classList.toggle('hidden', type !== 'success');
        iconError.classList.toggle('hidden', type !== 'error');
        msgEl.innerText = message;
        toast.classList.remove('hidden');

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    function renderInbox() {
        const container = document.getElementById('inboxItemsList');
        const unreadCount = messages.filter(m => !m.read_at).length;

        document.getElementById('totalCountEl').innerText = messages.length;
        document.getElementById('unreadCountEl').innerText = unreadCount;

        if (messages.length === 0) {
            container.innerHTML = '<p class="p-8 text-center text-sm text-slate-500">No messages received yet.</p>';
            return;
        }

        container.innerHTML = messages.map(msg => {
            const isSelected = selectedId === msg.id;
            const isRead = !!msg.read_at;
            const dateStr = new Date(msg.created_at).toLocaleDateString();

            return `
                <div
                    onclick="selectMessage(${msg.id})"
                    class="p-4 cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-slate-700/50 ${isSelected ? 'bg-slate-100/70 dark:bg-slate-700/40' : ''}"
                >
                    <div class="flex justify-between items-start mb-1">
                        <span class="text-sm ${!isRead ? 'text-slate-900 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-300 font-medium'}">
                            ${esc(msg.name)}
                        </span>
                        <span class="text-[10px] text-slate-400 tabular-nums">${esc(dateStr)}</span>
                    </div>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 truncate">${esc(msg.subject || 'No Subject')}</p>
                    <p class="text-xs text-slate-400 truncate mt-1">${esc(msg.message)}</p>
                </div>
            `;
        }).join('');
    }

    async function selectMessage(id) {
        selectedId = id;
        const msg = messages.find(m => m.id === id);
        if (!msg) return;

        // Mobile UI toggles
        const inboxCol = document.getElementById('inboxListCol');
        const detailCol = document.getElementById('messageDetailCol');
        inboxCol.classList.add('hidden', 'lg:flex');
        detailCol.classList.remove('hidden');

        // Render details
        document.getElementById('emptyDetailState').classList.add('hidden');
        document.getElementById('activeDetailView').classList.remove('hidden');

        document.getElementById('detailSubject').innerText = msg.subject || 'Inquiry';
        document.getElementById('detailDate').innerText = `Received on ${new Date(msg.created_at).toLocaleString()}`;
        document.getElementById('detailName').innerText = msg.name;
        document.getElementById('detailEmail').innerText = msg.email;
        document.getElementById('detailBody').innerText = msg.message;

        const phoneCont = document.getElementById('detailPhoneContainer');
        if (msg.phone) {
            document.getElementById('detailPhone').innerText = msg.phone;
            phoneCont.classList.remove('hidden');
        } else {
            phoneCont.classList.add('hidden');
        }

        renderInbox();

        // Mark as read if needed
        if (!msg.read_at) {
            msg.read_at = new Date().toISOString();
            renderInbox();

            try {
                await fetch(`/api/admin/contact-messages/${id}/read`, {
                    method: 'PUT',
                    headers: apiHeaders(),
                    credentials: 'same-origin'
                });
            } catch (err) {
                console.error('Failed to mark message as read', err);
            }
        }
    }

    function clearSelectionMobile() {
        selectedId = null;
        document.getElementById('inboxListCol').classList.remove('hidden');
        document.getElementById('messageDetailCol').classList.add('hidden');
        renderInbox();
    }

    async function handleDeleteSelected() {
        if (!selectedId) return;
        if (!confirm('Are you sure you want to delete this message?')) return;

        const idToDelete = selectedId;
        try {
            const res = await fetch(`/api/admin/contact-messages/${idToDelete}`, {
                method: 'DELETE',
                headers: apiHeaders(),
                credentials: 'same-origin'
            });

            if (!res.ok) throw new Error('Failed to delete message');

            messages = messages.filter(m => m.id !== idToDelete);
            selectedId = null;

            document.getElementById('activeDetailView').classList.add('hidden');
            document.getElementById('emptyDetailState').classList.remove('hidden');

            if (window.innerWidth < 1024) {
                clearSelectionMobile();
            } else {
                renderInbox();
            }

            showToast('success', 'Message deleted successfully.');
        } catch (err) {
            showToast('error', 'Failed to delete message.');
        }
    }

    renderInbox();
</script>

</x-layouts.admin>