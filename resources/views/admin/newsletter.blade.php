<x-layouts.admin title="Newsletter Management | Admin">

@php
    // Fetch subscribers robustly (trying common table names for newsletter)
    try {
        $subscribers = \Illuminate\Support\Facades\DB::table('newsletter_subscribers')->orderBy('created_at', 'desc')->get();
    } catch (\Throwable $e) {
        try {
            $subscribers = \Illuminate\Support\Facades\DB::table('newsletters')->orderBy('created_at', 'desc')->get();
        } catch (\Throwable $e2) {
            \Log::error('Newsletter subscribers load failed: ' . $e2->getMessage());
            $subscribers = collect([]);
        }
    }
@endphp

<div class="p-6 max-w-7xl mx-auto space-y-6 font-sans min-h-screen">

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

    <!-- Header Area -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-xl font-semibold text-[#1A1C4B] dark:text-white tracking-tight">Newsletter Management</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1">Manage subscriptions, export lists, and broadcast campaigns.</p>
        </div>
        <button
            onclick="handleExportCSV()"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-slate-300 dark:hover:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold py-2 px-4 rounded-sm text-xs transition-colors shadow-sm flex items-center gap-2"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke-linecap="round" stroke-linejoin="round" /></svg>
            Export to CSV
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        <!-- Left Column: Subscriber Table -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="p-5 border-b border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="flex items-center gap-2 text-[#1A1C4B] dark:text-indigo-400">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <h2 class="text-sm font-semibold">Active Subscribers (<span id="subscriberCount">{{ $subscribers->count() }}</span>)</h2>
                </div>

                <div class="relative w-full sm:w-64">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1.5 bottom-1.5 my-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <input
                        type="text"
                        id="searchInput"
                        placeholder="Search emails..."
                        class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-xs rounded-sm pl-9 pr-3 py-2 outline-none focus:border-slate-300 dark:focus:border-slate-500 transition-colors"
                    />
                </div>
            </div>

            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/40 border-b border-slate-200 dark:border-slate-700">
                            <th class="px-5 py-3 text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Email Address</th>
                            <th class="px-5 py-3 text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Subscribed Date</th>
                            <th class="px-5 py-3 text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody" class="divide-y divide-slate-100 dark:divide-slate-700/50">
                        <!-- Populated by Javascript -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Column: Bulk Email Composer -->
        <div class="lg:col-span-1 bg-white dark:bg-slate-800 rounded-md shadow-sm border border-slate-200 dark:border-slate-700 p-6 sticky top-6">
            <h2 class="text-sm font-semibold text-[#1A1C4B] dark:text-white border-b border-slate-100 dark:border-slate-700 pb-4 mb-4 flex items-center gap-2">
                <svg class="w-4 h-4 text-[#f97316]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><line x1="22" y1="2" x2="11" y2="13" stroke-linecap="round" stroke-linejoin="round" /><polygon points="22 2 15 22 11 13 2 9 22 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                Compose Broadcast
            </h2>

            <div id="emailStatusContainer" class="hidden p-3 rounded-sm text-xs font-semibold border mb-4"></div>

            <form onsubmit="handleBulkEmail(event)" class="space-y-4">
                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Subject Line</label>
                    <input
                        type="text"
                        id="subject"
                        required
                        placeholder="e.g. Weekend Laundry Discount!"
                        class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm px-4 py-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#1A1C4B] dark:focus:ring-indigo-500 focus:border-[#1A1C4B] dark:focus:border-indigo-500 transition-all text-slate-800 dark:text-slate-100"
                    />
                </div>

                <div>
                    <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Email Message</label>
                    <textarea
                        id="message"
                        required
                        rows="6"
                        placeholder="Write your campaign message here..."
                        class="w-full border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 rounded-sm px-4 py-2.5 text-sm font-medium outline-none focus:ring-1 focus:ring-[#1A1C4B] dark:focus:ring-indigo-500 focus:border-[#1A1C4B] dark:focus:border-indigo-500 transition-all text-slate-800 dark:text-slate-100 resize-none"
                    ></textarea>
                </div>

                <div class="bg-slate-50 dark:bg-slate-900/40 p-3 rounded-sm border border-slate-100 dark:border-slate-700 mb-4">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 font-medium text-center">
                        This message will be sent to all <strong id="broadcastCountText">{{ $subscribers->count() }}</strong> active subscribers.
                    </p>
                </div>

                <button
                    type="submit"
                    id="sendBtn"
                    class="w-full bg-[#1A1C4B] hover:bg-[#25286a] dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white font-semibold py-2.5 rounded-sm text-xs uppercase tracking-wider shadow-sm transition-colors flex items-center justify-center gap-2 disabled:opacity-50"
                >
                    <span id="sendText">Send Broadcast</span>
                </button>
            </form>
        </div>

    </div>
</div>

<script>
    let subscribers = @json($subscribers);
    let toastTimer = null;
    const tbody = document.getElementById('tableBody');
    const searchInput = document.getElementById('searchInput');

    // Utility: request headers
    function apiHeaders(extra) {
        return Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }, extra || {});
    }

    // Utility: escape text before injecting into HTML
    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v === null || v === undefined ? '' : String(v);
        return d.innerHTML;
    }

    // Utility: Format Date
    function formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    // Utility: Toast Notification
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

    // Render Table
    function renderTable() {
        const searchTerm = searchInput.value.toLowerCase();

        const filtered = subscribers.filter(sub =>
            (sub.email || '').toLowerCase().includes(searchTerm)
        );

        // Update counts
        document.getElementById('subscriberCount').innerText = subscribers.length;
        document.getElementById('broadcastCountText').innerText = subscribers.length;
        document.getElementById('sendBtn').disabled = subscribers.length === 0;

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="3" class="px-5 py-8 text-center text-xs text-slate-400 dark:text-slate-500 font-medium">
                        No subscribers found.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = filtered.map(sub => `
            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-700/30 transition-colors">
                <td class="px-5 py-3 text-xs font-semibold text-slate-700 dark:text-slate-300">${esc(sub.email)}</td>
                <td class="px-5 py-3 text-xs text-slate-500 font-medium">${esc(formatDate(sub.created_at))}</td>
                <td class="px-5 py-3 text-right">
                    <button
                        onclick="handleDelete(${sub.id})"
                        class="text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 p-1.5 rounded-sm transition-colors inline-block"
                        title="Delete Subscriber"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><polyline points="3 6 5 6 21 6" /><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" /></svg>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    // Event Listener for Search
    searchInput.addEventListener('input', renderTable);

    // Delete Subscriber
    window.handleDelete = async function(id) {
        const sub = subscribers.find(s => s.id === id);
        if (!sub) return;
        const email = sub.email;
        if (!confirm(`Are you sure you want to remove ${email} from the list?`)) return;

        try {
            const res = await fetch(`/api/admin/newsletter/${id}`, {
                method: 'DELETE',
                headers: apiHeaders(),
                credentials: 'same-origin'
            });

            if (!res.ok) throw new Error('Failed to delete subscriber');

            subscribers = subscribers.filter(s => s.id !== id);
            renderTable();
            showToast('success', `${email} has been unsubscribed.`);
        } catch (err) {
            showToast('error', 'Failed to delete subscriber.');
        }
    };

    // Export CSV
    window.handleExportCSV = function() {
        if (subscribers.length === 0) return showToast('error', 'No subscribers to export.');

        const csvCell = (v) => `"${String(v === null || v === undefined ? '' : v).replace(/"/g, '""')}"`;
        const headers = ['ID', 'Email Address', 'Date Subscribed'];
        const rows = subscribers.map(sub => [
            sub.id,
            csvCell(sub.email),
            csvCell(formatDate(sub.created_at))
        ]);

        const csvContent = [headers, ...rows].map(e => e.join(",")).join("\n");
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `freshmark_subscribers_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);

        showToast('success', 'Subscriber list exported successfully.');
    };

    // Bulk Email Submission
    window.handleBulkEmail = async function(e) {
        e.preventDefault();
        if (subscribers.length === 0) return showToast('error', 'No subscribers to send to.');

        const btn = document.getElementById('sendBtn');
        const text = document.getElementById('sendText');
        const statusBox = document.getElementById('emailStatusContainer');
        const subjectField = document.getElementById('subject');
        const messageField = document.getElementById('message');

        btn.disabled = true;
        text.innerText = 'Sending...';
        statusBox.classList.add('hidden');

        try {
            const res = await fetch('/api/admin/newsletter/bulk-email', {
                method: 'POST',
                headers: apiHeaders({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({
                    subject: subjectField.value,
                    message: messageField.value
                })
            });

            let data = {};
            try { data = await res.json(); } catch (_) { /* non-JSON response */ }
            if (!res.ok) throw new Error(data.message || 'Failed to send bulk emails.');

            // Success feedback
            statusBox.className = 'p-3 rounded-sm text-xs font-semibold border mb-4 bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20';
            statusBox.innerText = `Emails successfully queued for ${subscribers.length} subscribers.`;
            statusBox.classList.remove('hidden');

            subjectField.value = '';
            messageField.value = '';

            showToast('success', 'Campaign broadcast initiated.');

            setTimeout(() => statusBox.classList.add('hidden'), 5000);
        } catch (err) {
            statusBox.className = 'p-3 rounded-sm text-xs font-semibold border mb-4 bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20';
            statusBox.innerText = err.message;
            statusBox.classList.remove('hidden');

            showToast('error', 'Broadcast failed.');
        } finally {
            btn.disabled = subscribers.length === 0;
            text.innerText = 'Send Broadcast';
        }
    };

    // Initial render
    renderTable();
</script>

</x-layouts.admin>