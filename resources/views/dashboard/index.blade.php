<x-layouts.app title="Customer Dashboard | FreshMark">

@php
    $customer = auth('sanctum')->user() ?? auth()->user();
    
    // Redirect if session is somehow invalid
    if (!$customer) {
        header("Location: /login");
        exit;
    }

    // Fetch Orders
    $orders = \Illuminate\Support\Facades\DB::table('orders')
        ->where('customer_id', $customer->id)
        ->orderBy('created_at', 'desc')
        ->get();
        
    $orderIds = $orders->pluck('id');
    $orderItems = \Illuminate\Support\Facades\DB::table('order_items')
        ->whereIn('order_id', $orderIds)
        ->get()
        ->groupBy('order_id');

    foreach($orders as $order) {
        $order->items = $orderItems->get($order->id) ?? collect([]);
    }

    $activeOrders = $orders->filter(fn($o) => !in_array($o->status, ['delivered', 'cancelled']));
    $completedOrders = $orders->filter(fn($o) => $o->status === 'delivered');

    // Fetch Reviews
    $reviews = \Illuminate\Support\Facades\DB::table('reviews')
        ->where('customer_id', $customer->id)
        ->orderBy('created_at', 'desc')
        ->get();
        
    foreach($reviews as $rev) {
        $revOrder = $orders->firstWhere('id', $rev->order_id);
        $rev->order_number = $revOrder ? $revOrder->order_number : null;
    }

    $settings = \App\Models\Setting::first() ?? (object)[];

    // Intelligent Greeting
    $hour = now()->hour;
    $greeting = 'Good evening';
    if ($hour < 12) $greeting = 'Good morning';
    elseif ($hour < 18) $greeting = 'Good afternoon';

    // Loyalty Math
    $loyaltyPoints = (float)($customer->loyalty_balance ?? 0);
    $pointsWorthKsh = $loyaltyPoints * 0.40;
    $canRedeemPoints = $pointsWorthKsh >= 200;
    $remainingPointsForReward = ceil((200 - $pointsWorthKsh) / 0.40);

    $isVerified = !empty($customer->email_verified_at) || empty($customer->email);

    // Progress Helper
    function getProgressStep($status) {
        $status = strtolower($status);
        if (str_contains($status, 'received')) return 0;
        if (str_contains($status, 'washing')) return 1;
        if (str_contains($status, 'drying')) return 2;
        if (str_contains($status, 'ironing')) return 3;
        if (str_contains($status, 'ready')) return 4;
        if (str_contains($status, 'delivered')) return 5;
        return 0;
    }
@endphp

<!-- Include JsBarcode for the tracking barcodes -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

<div class="w-full font-sans text-slate-800 bg-[#F4F6F8] min-h-screen pt-24 sm:pt-28 pb-16">
    <main class="max-w-6xl mx-auto px-4 sm:px-6 w-full space-y-6">
        
        <!-- =========================================
             1. INTELLIGENT WELCOME HEADER
        ========================================= -->
        <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-slate-200/60 relative overflow-hidden flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="absolute top-0 right-0 -mt-16 -mr-16 w-64 h-64 bg-gradient-to-br from-orange-50 to-indigo-50 rounded-full blur-3xl opacity-60 pointer-events-none"></div>
            
            <div class="relative z-10">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#1A1C4B] tracking-tight mb-1.5">
                    {{ $greeting }}, {{ explode(' ', $customer->name)[0] }}
                </h1>
                <p class="text-sm text-slate-500 font-medium">
                    You currently have <span class="text-[#f97316] font-semibold">{{ $activeOrders->count() }} active orders</span> in progress and <span class="font-semibold text-[#1A1C4B]">{{ number_format($loyaltyPoints) }} points</span> available.
                </p>
            </div>
            
            <div class="relative z-10 flex flex-wrap items-center gap-3 w-full md:w-auto">
                @if($isVerified)
                    <a href="/customer/orders/new" class="flex-1 md:flex-none bg-[#f97316] hover:bg-[#ea580c] text-white font-semibold py-2.5 px-6 rounded-xl text-sm transition-all shadow-md shadow-orange-500/20 hover:shadow-orange-500/30 hover:-translate-y-0.5 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Request Pickup
                    </a>
                @else
                    <button onclick="document.getElementById('verificationModal').classList.remove('hidden')" class="flex-1 md:flex-none bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 font-semibold py-2.5 px-6 rounded-xl text-sm transition-colors flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10" /><path d="M12 8v4M12 16h.01" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        Verify Email
                    </button>
                @endif
                
                <div class="flex items-center gap-2">
                    <button onclick="document.getElementById('settingsDrawer').classList.remove('hidden')" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 bg-white hover:bg-slate-50 shadow-sm transition-all hover:-translate-y-0.5" title="Profile Settings">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <button onclick="handleLogout()" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 bg-white hover:bg-red-50 hover:text-red-600 hover:border-red-200 shadow-sm transition-all hover:-translate-y-0.5" title="Sign out">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- =========================================
             2. METRICS, LOYALTY REDEMPTION & REFERRAL
        ========================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Stats Column -->
            <div class="lg:col-span-1 flex flex-col gap-6">
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/60 flex flex-col justify-between">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-100 text-[#1A1C4B] flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Total Orders</span>
                    </div>
                    <p class="text-4xl font-bold text-[#1A1C4B] tabular-nums tracking-tight">{{ $orders->count() }}</p>
                </div>

                <div class="bg-gradient-to-br from-orange-50 to-white rounded-2xl p-6 shadow-sm border border-orange-100 flex flex-col justify-between relative overflow-hidden">
                    <div class="absolute -right-8 -top-8 w-32 h-32 bg-orange-200/30 rounded-full blur-2xl"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white border border-orange-100 shadow-sm text-[#f97316] flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="7" /><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </div>
                                <span class="text-xs font-bold text-slate-600 uppercase tracking-widest">Loyalty Points</span>
                            </div>
                            @if($canRedeemPoints)
                                <span class="text-[10px] bg-emerald-500 text-white px-2 py-1 rounded-md font-bold uppercase tracking-wider shadow-sm">Redeemable</span>
                            @endif
                        </div>
                        <p class="text-4xl font-bold text-[#1A1C4B] tabular-nums tracking-tight">
                            {{ number_format($loyaltyPoints) }} <span class="text-sm font-semibold text-slate-500">pts</span>
                        </p>
                        <p class="text-sm font-semibold text-emerald-600 mt-1.5 tabular-nums flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" /></svg> 
                            Value: KES {{ number_format($pointsWorthKsh, 2) }}
                        </p>
                    </div>

                    <div class="mt-5 pt-5 border-t border-orange-100/60 relative z-10">
                        @if($canRedeemPoints)
                            <a href="/customer/orders/new?redeem=true" class="w-full text-sm font-bold bg-emerald-600 hover:bg-emerald-500 text-white py-3 rounded-xl transition-all shadow-md shadow-emerald-500/20 flex items-center justify-center gap-2">
                                Redeem on Next Order 
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </a>
                        @else
                            <p class="text-[11.5px] text-slate-600 bg-white/60 backdrop-blur-sm p-3 rounded-xl border border-orange-100 leading-relaxed font-medium">
                                Reach <span class="font-bold text-[#1A1C4B]">KES 200</span> ({{ number_format($remainingPointsForReward) }} more pts) to unlock redemption.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Referral & Review Quick Action Column -->
            <div class="lg:col-span-2 grid grid-cols-1 gap-6">
                <div class="bg-[#1A1C4B] rounded-2xl p-6 sm:p-8 shadow-lg relative overflow-hidden flex flex-col justify-center border border-[#25286a]">
                    <div class="absolute right-0 bottom-0 w-64 h-64 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -left-10 -top-10 w-40 h-40 bg-orange-500/20 rounded-full blur-3xl pointer-events-none"></div>
                    
                    <div class="relative z-10">
                        <div class="flex items-center gap-2 mb-3.5 text-[#f97316]">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 3l1.912 5.813a2 2 0 001.275 1.275L21 12l-5.813 1.912a2 2 0 00-1.275 1.275L12 21l-1.912-5.813a2 2 0 00-1.275-1.275L3 12l5.813-1.912a2 2 0 001.275-1.275L12 3z" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            <h2 class="text-[11px] font-bold uppercase tracking-widest text-orange-400">Unlock Rewards</h2>
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-bold text-white mb-3 tracking-tight">Share the FreshMark Experience</h3>
                        <p class="text-slate-300 text-[13px] sm:text-sm mb-8 max-w-md font-medium leading-relaxed">
                            Invite friends to use FreshMark. When they sign up and place their first order using your code, you'll instantly earn bonus loyalty points to use on your next wash.
                        </p>
                        
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                            <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-xl px-5 py-3 flex items-center justify-center min-w-[200px]">
                                <span class="text-lg font-bold tracking-[0.2em] font-mono text-white">{{ $customer->referral_code ?? '------' }}</span>
                            </div>
                            <button onclick="copyReferral('{{ $customer->referral_code }}')" id="referralBtn" class="bg-white hover:bg-slate-50 text-[#1A1C4B] font-bold py-3 px-8 rounded-xl text-sm transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5">
                                Copy Invite Code
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 text-amber-500 flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-6 h-6 fill-amber-400" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-[#1A1C4B] tracking-tight">Rate Your Experience</h3>
                            <p class="text-[13px] text-slate-500 font-medium mt-0.5">Share your feedback to help us improve.</p>
                        </div>
                    </div>
                    <button onclick="openReviewModal(null, 'General Service')" class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 px-6 rounded-xl text-sm transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2 shrink-0">
                        Leave a Review 
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- =========================================
             3. ACTIVE ORDERS LIST & APP-LIKE TRACKER
        ========================================= -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <h2 class="text-lg font-bold text-[#1A1C4B] tracking-tight flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#f97316]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Active Orders
                </h2>
                <span class="text-[11px] font-bold bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-lg uppercase tracking-widest shadow-sm">
                    {{ $activeOrders->count() }} In Progress
                </span>
            </div>

            @if($activeOrders->isEmpty())
                <div class="text-center py-16 px-4">
                    <div class="w-16 h-16 bg-slate-50 border border-slate-100 text-slate-300 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                        <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </div>
                    <h3 class="text-base font-bold text-[#1A1C4B] mb-1.5">No active orders right now</h3>
                    <p class="text-sm text-slate-500 font-medium mb-6">When you schedule or drop off laundry, you can track it live here.</p>
                    <a href="/customer/orders/new" class="inline-flex items-center gap-2 bg-white border border-slate-200 hover:border-orange-200 hover:text-orange-600 text-slate-700 font-bold py-2.5 px-6 rounded-xl text-sm transition-all shadow-sm hover:shadow-md">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg> 
                        Start a New Order
                    </a>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($activeOrders as $order)
                        <div class="p-6 md:p-8 hover:bg-slate-50/30 transition-colors">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                                <div>
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="text-xs font-bold text-slate-600 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-md uppercase tracking-widest">
                                            #{{ $order->order_number }}
                                        </span>
                                    </div>
                                    <p class="text-base font-bold text-[#1A1C4B]">{{ $order->items->count() }} Garments / Items</p>
                                    <p class="text-[13px] text-slate-500 font-medium mt-1">Submitted on {{ date('d M Y', strtotime($order->created_at)) }}</p>
                                </div>
                                <div class="text-left md:text-right">
                                    <span class="text-[11px] font-bold text-[#f97316] uppercase tracking-widest block mb-1.5">{{ str_replace('_', ' ', $order->status) }}</span>
                                    <p class="text-xl font-bold text-[#1A1C4B] tabular-nums tracking-tight">KES {{ number_format($order->total_amount) }}</p>
                                </div>
                            </div>

                            <!-- Premium App-Like Progress Tracker -->
                            @php
                                $currentProgress = getProgressStep($order->status);
                                $progressPercent = min(100, ($currentProgress / 4) * 80);
                            @endphp
                            <div class="relative pt-2 pb-6">
                                <div class="absolute top-5 left-[10%] right-[10%] h-1 bg-slate-100 rounded-full z-0"></div>
                                <div class="absolute top-5 left-[10%] h-1 bg-[#f97316] rounded-full z-0 transition-all duration-700 ease-out" style="width: {{ $progressPercent }}%"></div>

                                <div class="flex justify-between relative z-10 px-2 sm:px-8">
                                    @foreach(['Received', 'Washing', 'Drying', 'Ready'] as $idx => $step)
                                        @php
                                            $stepIndex = $step === 'Ready' ? 4 : $idx;
                                            $isCompleted = $currentProgress > $stepIndex;
                                            $isCurrent = $currentProgress === $stepIndex;
                                        @endphp
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center transition-all duration-500 shadow-sm
                                                {{ $isCompleted ? 'bg-[#1A1C4B] text-white border-none' : 
                                                   ($isCurrent ? 'bg-[#f97316] text-white ring-4 ring-orange-100 border-none' : 'bg-white border-2 border-slate-200 text-slate-300') }}"
                                            >
                                                @if($isCompleted)
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                                @elseif($isCurrent)
                                                    <div class="w-2.5 h-2.5 bg-white rounded-full animate-pulse"></div>
                                                @else
                                                    <div class="w-2 h-2 bg-slate-200 rounded-full"></div>
                                                @endif
                                            </div>
                                            <span class="text-[11px] font-bold uppercase tracking-widest transition-colors {{ $isCurrent ? 'text-[#f97316]' : ($isCompleted ? 'text-[#1A1C4B]' : 'text-slate-400') }}">
                                                {{ $step }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if(str_contains(strtolower($order->status), 'ready') && !empty($order->tracking_barcode))
                                <div class="mt-6 p-5 border border-emerald-200 bg-emerald-50/50 rounded-xl flex flex-col sm:flex-row items-center justify-between gap-5 shadow-inner">
                                    <div class="flex items-center gap-3 text-emerald-800">
                                        <div class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </div>
                                        <div>
                                            <p class="text-[13px] font-bold uppercase tracking-wider">Ready for Collection</p>
                                            <p class="text-[11px] font-medium text-emerald-600/80 mt-0.5">Show barcode at counter</p>
                                        </div>
                                    </div>
                                    <div class="bg-white p-3 rounded-lg border border-emerald-100/60 shadow-sm shrink-0 flex justify-center">
                                        <svg class="barcode-svg"
                                            jsbarcode-value="{{ $order->tracking_barcode }}"
                                            jsbarcode-width="1.5"
                                            jsbarcode-height="40"
                                            jsbarcode-fontsize="11"
                                            jsbarcode-background="#ffffff"
                                            jsbarcode-linecolor="#000000"
                                            jsbarcode-margin="0">
                                        </svg>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- =========================================
             4. PAST ORDERS HISTORY & REVIEWS
        ========================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Past Orders -->
            @if($completedOrders->isNotEmpty())
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 p-6 sm:p-8 space-y-5">
                    <h2 class="text-base font-bold text-[#1A1C4B] tracking-tight border-b border-slate-100 pb-5">Order History</h2>
                    <div class="space-y-3 max-h-72 overflow-y-auto custom-scrollbar pr-2">
                        @foreach($completedOrders as $order)
                            <div class="flex justify-between items-center p-4 rounded-xl bg-slate-50 border border-slate-100 hover:border-slate-300 hover:bg-white hover:shadow-sm transition-all group">
                                <div>
                                    <p class="font-bold text-[13px] text-[#1A1C4B]">#{{ $order->order_number }}</p>
                                    <p class="text-[11px] font-medium text-slate-500 mt-1">{{ date('d M Y', strtotime($order->created_at)) }}</p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="text-right">
                                        <p class="font-bold text-[13px] text-[#1A1C4B] tabular-nums mb-1.5">KES {{ number_format($order->total_amount) }}</p>
                                        <span class="text-[9px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-md uppercase tracking-widest">Delivered</span>
                                    </div>
                                    <button 
                                        onclick="openReviewModal({{ $order->id }}, '{{ $order->order_number }}')"
                                        class="w-8 h-8 flex items-center justify-center bg-white border border-slate-200 group-hover:border-[#1A1C4B] group-hover:text-[#1A1C4B] text-slate-400 rounded-lg transition-colors shadow-sm"
                                        title="Rate Order"
                                    >
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Submitted Reviews History -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/60 p-6 sm:p-8 space-y-5">
                <h2 class="text-base font-bold text-[#1A1C4B] tracking-tight border-b border-slate-100 pb-5 flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-amber-400 fill-amber-400" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    Your Reviews
                </h2>
                @if($reviews->isEmpty())
                    <div class="text-center py-12 px-4 bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                        <svg class="w-8 h-8 text-slate-300 mx-auto mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <p class="text-sm font-bold text-slate-700">No reviews yet</p>
                        <p class="text-[12px] font-medium text-slate-500 mt-1">Share your thoughts on your next completed order.</p>
                    </div>
                @else
                    <div class="space-y-4 max-h-72 overflow-y-auto custom-scrollbar pr-2">
                        @foreach($reviews as $rev)
                            <div class="p-4 bg-white border border-slate-100 shadow-sm rounded-xl space-y-2.5">
                                <div class="flex justify-between items-start">
                                    <div class="flex items-center gap-1.5 bg-amber-50 px-2.5 py-1 rounded-md border border-amber-100/50">
                                        <svg class="w-3.5 h-3.5 text-amber-500 fill-amber-500" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        <span class="text-[11px] font-bold text-amber-700">{{ $rev->rating }}.0</span>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-400 tracking-wider uppercase">{{ date('d M Y', strtotime($rev->created_at)) }}</span>
                                </div>
                                @if($rev->order_number)
                                    <p class="text-[11px] font-bold text-[#f97316] uppercase tracking-wider">Order #{{ $rev->order_number }}</p>
                                @endif
                                <p class="text-[13px] font-medium text-slate-600 leading-relaxed">
                                    {{ $rev->comment ?: 'No comment provided.' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </main>

    <!-- =========================================
         MODALS & OVERLAYS
    ========================================= -->

    <!-- Review Modal -->
    <div id="reviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 transition-opacity">
        <div class="bg-white rounded-3xl max-w-md w-full p-8 shadow-2xl border border-slate-200 space-y-6">
            <div class="flex justify-between items-center">
                <h3 id="reviewTitle" class="text-lg font-bold text-[#1A1C4B] tracking-tight">Rate Our Service</h3>
                <button onclick="closeReviewModal()" class="w-8 h-8 bg-slate-50 hover:bg-slate-100 flex items-center justify-center rounded-full text-slate-400 hover:text-slate-700 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>
            <form id="reviewForm" class="space-y-5">
                @csrf
                <input type="hidden" id="reviewOrderId" name="order_id" value="">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2.5">Star Rating (1 - 5)</label>
                    <select name="rating" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900">
                        <option value="5">★★★★★ (5 Stars - Excellent)</option>
                        <option value="4">★★★★☆ (4 Stars - Good)</option>
                        <option value="3">★★★☆☆ (3 Stars - Average)</option>
                        <option value="2">★★☆☆☆ (2 Stars - Poor)</option>
                        <option value="1">★☆☆☆☆ (1 Star - Terrible)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2.5">Comment (Optional)</label>
                    <textarea name="comment" rows="4" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 placeholder:text-slate-400" placeholder="How was our service? Let us know what you loved or how we can improve."></textarea>
                </div>
                <div class="flex gap-3 pt-3">
                    <button type="button" onclick="closeReviewModal()" class="flex-1 py-3.5 border border-slate-200 rounded-xl text-[13px] font-bold text-slate-600 hover:bg-slate-50 transition-colors">Cancel</button>
                    <button type="submit" id="reviewSubmitBtn" class="flex-1 py-3.5 bg-slate-900 text-white rounded-xl text-[13px] font-bold hover:bg-slate-800 shadow-md flex items-center justify-center gap-2 transition-all">Submit Review</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Verification Modal -->
    <div id="verificationModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 transition-opacity">
        <div class="bg-white rounded-3xl max-w-sm w-full p-8 shadow-2xl border border-slate-200 text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-amber-400"></div>
            <div class="w-16 h-16 bg-amber-50 text-amber-500 border-4 border-white shadow-sm rounded-full flex items-center justify-center mx-auto mb-5 -mt-2">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
            <h2 class="text-xl font-bold text-[#1A1C4B] mb-2 tracking-tight">Verify Your Email</h2>
            <p class="text-[13px] text-slate-500 mb-8 font-medium leading-relaxed">
                Your account is active, but please verify your email (<strong class="text-slate-800">{{ $customer->email }}</strong>) to unlock online scheduling.
            </p>
            <div class="space-y-3">
                <button type="button" onclick="resendVerification()" id="resendBtn" class="w-full bg-[#1A1C4B] hover:bg-[#25286a] text-white font-bold py-3.5 rounded-xl text-xs uppercase tracking-widest transition-all shadow-md hover:shadow-lg">
                    Resend Verification Link
                </button>
                <button type="button" onclick="document.getElementById('verificationModal').classList.add('hidden')" class="w-full bg-white hover:bg-slate-50 text-slate-600 font-bold py-3.5 rounded-xl text-xs uppercase tracking-widest transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Settings Drawer -->
    <div id="settingsDrawer" class="hidden fixed inset-0 z-[70] flex justify-end bg-slate-900/40 backdrop-blur-sm transition-opacity">
        <div class="bg-white w-full max-w-md h-full shadow-2xl border-l border-slate-200 flex flex-col transform transition-transform">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-base font-bold text-[#1A1C4B] tracking-tight">Profile Settings</h2>
                <button onclick="document.getElementById('settingsDrawer').classList.add('hidden')" class="w-8 h-8 bg-white border border-slate-200 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:border-slate-300 shadow-sm transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-6 sm:p-8 space-y-8 custom-scrollbar">
                <form id="profileForm" class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2">Full Name</label>
                        <input type="text" name="name" required value="{{ $customer->name }}" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2">Phone Number</label>
                        <input type="tel" name="phone" required value="{{ $customer->phone }}" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-widest mb-2">Email Address</label>
                        <input type="email" name="email" value="{{ $customer->email }}" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                    </div>

                    <div class="pt-6 border-t border-slate-100">
                        <h3 class="text-sm font-bold text-[#1A1C4B] mb-4">Change Password</h3>
                        <div class="space-y-4">
                            <input type="password" name="current_password" placeholder="Current Password" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                            <input type="password" name="new_password" placeholder="New Password" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                            <input type="password" name="new_password_confirmation" placeholder="Confirm New Password" class="w-full border border-slate-200 bg-white rounded-xl p-3 text-sm font-medium outline-none focus:ring-2 focus:ring-[#f97316]/20 focus:border-[#f97316] transition-all text-slate-900 shadow-sm" />
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" id="profileSubmitBtn" class="w-full bg-[#1A1C4B] hover:bg-[#25286a] text-white font-bold py-3.5 rounded-xl text-[13px] uppercase tracking-widest shadow-md transition-all">
                            Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize Barcodes
    document.addEventListener("DOMContentLoaded", function() {
        if(typeof JsBarcode !== 'undefined') {
            JsBarcode(".barcode-svg").init();
        }
    });

    // Copy Referral
    function copyReferral(code) {
        navigator.clipboard.writeText(code);
        const btn = document.getElementById('referralBtn');
        btn.innerText = 'Code Copied!';
        setTimeout(() => btn.innerText = 'Copy Invite Code', 2000);
    }

    // Review Modal Functions
    function openReviewModal(orderId, orderNumber) {
        document.getElementById('reviewOrderId').value = orderId || '';
        document.getElementById('reviewTitle').innerText = orderId ? `Review Order #${orderNumber}` : 'Rate Our Service';
        document.getElementById('reviewModal').classList.remove('hidden');
    }
    
    function closeReviewModal() {
        document.getElementById('reviewModal').classList.add('hidden');
        document.getElementById('reviewForm').reset();
    }

    document.getElementById('reviewForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('reviewSubmitBtn');
        btn.disabled = true;
        btn.innerText = 'Submitting...';

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        try {
            const res = await fetch('/api/customer/reviews', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': data._token
                },
                body: JSON.stringify(data)
            });
            if(res.ok) window.location.reload();
            else alert('Failed to submit review.');
        } catch(err) {
            alert('An error occurred.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Submit Review';
        }
    });

    // Settings Profile Update
    document.getElementById('profileForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('profileSubmitBtn');
        btn.disabled = true;
        btn.innerText = 'Saving...';

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        try {
            const res = await fetch('/api/customer/profile', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': data._token
                },
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if(res.ok) {
                alert('Profile updated successfully.');
                window.location.reload();
            } else {
                alert(result.message || 'Update failed.');
            }
        } catch(err) {
            alert('An error occurred.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Save Settings';
        }
    });

    // Verification Resend
    async function resendVerification() {
        const btn = document.getElementById('resendBtn');
        btn.disabled = true;
        btn.innerText = 'Generating Link...';
        
        try {
            const res = await fetch('/api/customer/email/resend', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value }
            });
            alert('Verification link sent to your email.');
        } catch (e) {
            alert('Failed to send verification email.');
        } finally {
            btn.disabled = false;
            btn.innerText = 'Resend Verification Link';
        }
    }

    // Logout
    async function handleLogout() {
        try {
            await fetch('/api/customer/logout', { 
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value }
            });
            localStorage.clear();
            window.location.href = '/login';
        } catch(e) {
            localStorage.clear();
            window.location.href = '/login';
        }
    }
</script>

</x-layouts.app>