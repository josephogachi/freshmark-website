<x-layouts.admin title="Customer Reviews & Ratings | Admin">

@php

    /*
     |--------------------------------------------------------------------------
     | Initial data (server-side, zero loading time)
     |--------------------------------------------------------------------------
     | Assumes tables: reviews (id, customer_id, order_id, rating, comment, created_at),
     | customers (id, name, phone), orders (id, order_number).
     | Adjust table/column names if your schema differs.
     */
    $reviews = collect();
    try {
        $reviews = \Illuminate\Support\Facades\DB::table('reviews as r')
            ->leftJoin('customers as c', 'c.id', '=', 'r.customer_id')
            ->leftJoin('orders as o', 'o.id', '=', 'r.order_id')
            ->select(
                'r.id', 'r.rating', 'r.comment', 'r.created_at',
                'c.name as customer_name', 'c.phone as customer_phone',
                'o.order_number'
            )
            ->orderByDesc('r.created_at')
            ->get();
    } catch (\Throwable $e) {
        \Log::error('Admin reviews load failed: ' . $e->getMessage());
        $reviews = collect();
    }

    /*
     |--------------------------------------------------------------------------
     | Icons (uniform line-icon set)
     |--------------------------------------------------------------------------
     */
    $icon = function (string $name, string $class = 'w-4 h-4') {
        $paths = [
            'printer'  => '<path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
            'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        ];
        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$paths[$name].'</svg>';
    };

    $star = function (string $class = 'w-3.5 h-3.5 fill-amber-500') {
        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
    };
@endphp

<div class="w-full flex flex-col gap-6 relative bg-[#F4F5F7] dark:bg-slate-900 min-h-screen pb-12 font-sans">

    {{-- Print Header --}}
    <div class="hidden print:block mb-6 border-b border-black pb-4">
        <h1 class="text-xl font-bold uppercase tracking-wider">FRESHMARK DRY CLEANERS</h1>
        <h2 class="text-sm font-medium mt-1">Customer Reviews &amp; Ratings Report</h2>
        <p class="text-xs text-slate-500 mt-1">Generated on: <span id="printTimestamp">{{ now()->format('n/j/Y, g:i:s A') }}</span></p>
    </div>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white dark:bg-slate-800 p-5 sm:p-6 rounded-md border border-slate-200 dark:border-slate-700 print:hidden">
        <div>
            <h1 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white flex items-center gap-2.5">
                {!! $icon('activity', 'w-5 h-5 text-slate-500') !!}
                Customer Reviews &amp; Ratings
            </h1>
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-1">Monitor feedback submitted by clients across services and orders.</p>
        </div>
        <button type="button" id="printReportBtn"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-medium text-sm py-2 px-4 rounded-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2 shadow-sm whitespace-nowrap">
            {!! $icon('printer', 'w-4 h-4') !!}
            Generate Report
        </button>
    </div>

    {{-- Reviews Table --}}
    <div class="bg-white dark:bg-slate-800 rounded-md print:rounded-none border border-slate-200 dark:border-slate-700 print:border-none overflow-hidden flex flex-col">
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300 print:text-black">
                <thead class="bg-slate-50 dark:bg-slate-900/40 print:bg-white text-[10px] uppercase font-semibold text-slate-500 dark:text-slate-400 tracking-wider print:text-black border-b border-slate-200 dark:border-slate-700 print:border-black">
                    <tr>
                        <th class="p-4 print:py-2">Customer</th>
                        <th class="p-4 print:py-2">Order #</th>
                        <th class="p-4 print:py-2">Rating</th>
                        <th class="p-4 print:py-2">Comment</th>
                        <th class="p-4 print:py-2">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/50 print:divide-slate-300">
                    @forelse ($reviews as $rev)
                        @php $rating = max(0, min(5, (int) $rev->rating)); @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 print:hover:bg-transparent transition-colors">
                            <td class="p-4 print:py-2 font-medium text-slate-900 dark:text-white print:text-black">
                                {{ $rev->customer_name ?: 'Unknown Client' }}
                                <div class="text-xs text-slate-400 dark:text-slate-500 font-normal mt-0.5">{{ $rev->customer_phone }}</div>
                            </td>
                            <td class="p-4 print:py-2 font-mono text-xs">{{ $rev->order_number ? '#'.$rev->order_number : 'General' }}</td>
                            <td class="p-4 print:py-2 whitespace-nowrap">
                                <div class="flex items-center gap-1 text-amber-500">
                                    @for ($i = 0; $i < $rating; $i++)
                                        {!! $star() !!}
                                    @endfor
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300 print:text-black ml-1.5 tabular-nums">{{ $rating }}.0</span>
                                </div>
                            </td>
                            <td class="p-4 print:py-2 text-slate-600 dark:text-slate-300 print:text-black max-w-xs text-sm">{{ $rev->comment ?: '-' }}</td>
                            <td class="p-4 print:py-2 text-slate-500 dark:text-slate-400 print:text-black whitespace-nowrap text-xs">
                                {{ $rev->created_at ? \Illuminate\Support\Carbon::parse($rev->created_at)->format('n/j/Y') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center text-slate-500 text-sm font-medium">No reviews found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
(function () {
    // Refresh the "Generated on" stamp with the viewer's local time right before printing
    window.addEventListener('beforeprint', () => {
        const el = document.getElementById('printTimestamp');
        if (el) el.textContent = new Date().toLocaleString();
    });

    document.getElementById('printReportBtn')?.addEventListener('click', () => window.print());
})();
</script>

</x-layouts.admin>