<x-layouts.app title="Customer Dashboard | FreshMark">

@php
    // The route is protected by "auth:customer", so a signed-in customer is always available here.
    $customer = auth('customer')->user();
    abort_unless($customer, 401);

    $orders  = collect([]);
    $reviews = collect([]);

    try {
        $orders = \Illuminate\Support\Facades\DB::table('orders')
            ->where('customer_id', $customer->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $orderItems = \Illuminate\Support\Facades\DB::table('order_items')
            ->whereIn('order_id', $orders->pluck('id'))
            ->get()
            ->groupBy('order_id');

        foreach ($orders as $order) {
            $order->items      = $orderItems->get($order->id) ?? collect([]);
            $order->item_count = (int) $order->items->sum('quantity') ?: $order->items->count();
        }

        $reviews = \Illuminate\Support\Facades\DB::table('reviews')
            ->where('customer_id', $customer->id)
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($reviews as $rev) {
            $revOrder = $orders->firstWhere('id', $rev->order_id);
            $rev->order_number = $revOrder ? $revOrder->order_number : null;
        }
    } catch (\Throwable $e) {
        \Log::error('Customer dashboard load failed: ' . $e->getMessage());
    }

    $isFinished       = fn ($o) => in_array($o->status, ['delivered', 'cancelled'], true);
    $activeOrders     = $orders->reject($isFinished)->values();
    $historyOrders    = $orders->filter($isFinished)->values();
    $completedOrders  = $orders->filter(fn ($o) => $o->status === 'delivered');
    $reviewedOrderIds = $reviews->pluck('order_id')->filter()->all();

    // Greeting (Nairobi time)
    $hour      = now('Africa/Nairobi')->hour;
    $greeting  = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = \Illuminate\Support\Str::before(trim($customer->name), ' ');

    // Loyalty math (25 pts = KES 10 -> 1 pt = KES 0.40). Redemption unlocks at KES 200 (= 500 pts).
    $loyaltyPoints            = (float) ($customer->loyalty_balance ?? 0);
    $pointsWorthKsh           = $loyaltyPoints * 0.40;
    $canRedeemPoints          = $pointsWorthKsh >= 200;
    $remainingPointsForReward = max(0, (int) ceil((200 - $pointsWorthKsh) / 0.40));
    $loyaltyPct               = (int) min(100, round(($pointsWorthKsh / 200) * 100));

    $isVerified = ! empty($customer->email_verified_at) || empty($customer->email);

    $shareText = "Hi! I use FreshMark Dry Cleaners for my laundry. Sign up with my referral code {$customer->referral_code} and we both earn loyalty points. " . url('/register');
    $shareUrl  = 'https://wa.me/?text=' . rawurlencode($shareText);

    /* ------------------------------------------------------------------
     |  Order tracking
     |  Online orders:  Requested -> Picked up -> Washing -> Drying -> Ironing -> Ready
     |  Walk-in orders: Received -> Washing -> Drying -> Ironing -> Ready
     | ------------------------------------------------------------------ */
    $onlineSteps = ['Requested', 'Picked up', 'Washing', 'Drying', 'Ironing', 'Ready'];
    $storeSteps  = ['Received', 'Washing', 'Drying', 'Ironing', 'Ready'];

    $isOnline = fn ($o) => in_array($o->status, ['pending_pickup', 'picked_up'], true)
        || str_contains((string) ($o->special_instructions ?? ''), 'Address:');

    $stageIndex = function ($o, bool $online) {
        $s = strtolower((string) $o->status);

        if ($online) {
            if (str_contains($s, 'ready'))    return 5;
            if (str_contains($s, 'ironing'))  return 4;
            if (str_contains($s, 'drying'))   return 3;
            if (str_contains($s, 'washing'))  return 2;
            if ($s === 'picked_up')           return 1;
            return 0;
        }

        if (str_contains($s, 'ready'))   return 4;
        if (str_contains($s, 'ironing')) return 3;
        if (str_contains($s, 'drying'))  return 2;
        if (str_contains($s, 'washing')) return 1;
        return 0;
    };

    $statusLabel = function ($o, bool $online) {
        $s = (string) $o->status;
        if ($online && in_array($s, ['pending_pickup', 'received'], true)) return 'Awaiting pickup';

        return [
            'pending_pickup'     => 'Awaiting pickup',
            'picked_up'          => 'Picked up',
            'received'           => 'Received',
            'washing'            => 'Washing',
            'drying'             => 'Drying',
            'ironing'            => 'Ironing',
            'ready_for_pickup'   => 'Ready for collection',
            'ready_for_delivery' => 'Ready for delivery',
            'delivered'          => 'Delivered',
            'cancelled'          => 'Cancelled',
        ][$s] ?? ucfirst(str_replace('_', ' ', $s));
    };

    $statusBadge = function ($status) {
        $s = strtolower((string) $status);
        if ($s === 'delivered' || str_contains($s, 'ready')) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        if ($s === 'cancelled') return 'bg-red-50 text-red-700 border-red-200';
        if (in_array($s, ['pending_pickup', 'received', 'picked_up'], true)) return 'bg-[#F1F3F9] text-[#14163F]/70 border-[#14163F]/10';
        return 'bg-[#E6F7FC] text-[#0B7A9E] border-[#BFE6F2]';
    };

    $paymentText = function ($o) {
        if (($o->payment_status ?? '') === 'paid') return 'Paid';
        return ($o->payment_method ?? '') === 'pay_on_delivery' ? 'Pay on delivery' : 'Payment pending';
    };

    $formatWhen = function ($value) {
        if (! $value) return null;
        try { return \Illuminate\Support\Carbon::parse($value)->format('D, d M Y \a\t H:i'); }
        catch (\Throwable $e) { return (string) $value; }
    };

    $pickupAddress = function ($o) {
        return preg_match('/Address:\s*(.+)$/s', (string) ($o->special_instructions ?? ''), $m) ? trim($m[1]) : null;
    };

    /* ---- Look and feel: same palette as the homepage ----
       navy #14163F text | aqua #0B8DB5 / #0EA5C6 accents | orange #F97316 only on main action buttons | 3px corners */
    $card       = 'bg-white border border-[#DDEFF6] rounded-[3px] shadow-[0_18px_38px_-30px_rgba(11,141,181,0.55)]';
    $label      = 'text-[11px] font-semibold uppercase tracking-[0.14em] text-[#0B7A9E]';
    $field      = 'w-full border border-[#14163F]/15 bg-white rounded-[3px] px-3 py-2.5 text-sm text-[#14163F] outline-none focus:border-[#0EA5C6] focus:ring-1 focus:ring-[#0EA5C6] transition-colors';
    $btnPrimary = 'inline-flex items-center justify-center gap-2 h-11 px-6 rounded-[3px] bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold transition';
    $btnNavy    = 'inline-flex items-center justify-center gap-2 h-11 px-6 rounded-[3px] bg-[#14163F] hover:bg-[#0B8DB5] text-white text-sm font-semibold transition';
    $btnGhost   = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-[3px] bg-white border border-[#14163F]/20 hover:border-[#0EA5C6] text-[#14163F] text-sm font-semibold transition';
    $iconBtn    = 'w-11 h-11 rounded-[3px] border border-[#14163F]/20 bg-white flex items-center justify-center text-[#14163F] transition';

    $bubbles = [[8, 22, 15, 0, 0], [22, 12, 12, 5, 1], [40, 40, 20, 2, 0], [58, 16, 13, 7, 1], [76, 32, 18, 1, 0], [92, 14, 11, 4, 1]];
    $wave = fn (string $fill) =>
        '<div class="fm-wave-wrap" aria-hidden="true"><svg class="fm-wave" viewBox="0 0 2880 80" preserveAspectRatio="none"><path fill="' . $fill . '" d="M0,40 C180,80 360,0 720,40 C1080,80 1260,0 1440,40 C1620,80 1800,0 2160,40 C2520,80 2700,0 2880,40 L2880,80 L0,80 Z"/></svg></div>';

    $tips = [
        ['title' => 'Place a pickup',            'text' => 'Choose New order, add your garments, then set a pickup time and address. If you drop your items at our store instead, we will record the order there.', 'icon' => '<path d="M12 5v14M5 12h14"/>'],
        ['title' => 'Follow your laundry',       'text' => 'Online orders move through Requested, Picked up, Washing, Drying, Ironing and Ready. Store drop-offs start at Received. We message you when your order is ready.', 'icon' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'],
        ['title' => 'Pay on delivery or pickup', 'text' => 'You pay when your items are handed back to you, by cash, M-Pesa or card. Each order shows its payment status.', 'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
        ['title' => 'Collect with your barcode', 'text' => 'When an order is ready, a barcode appears on it. Show it at the counter or to our rider.', 'icon' => '<path d="M4 6v12M8 6v12M12 6v12M16 6v12M20 6v12"/>'],
        ['title' => 'Earn and use points',       'text' => 'Paid orders earn loyalty points. Once your balance is worth KES 200 (500 points), tick "Use loyalty points" at checkout.', 'icon' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'],
        ['title' => 'Invite friends',            'text' => 'Share your referral code. When a friend signs up with it, you earn bonus points towards your next wash.', 'icon' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>'],
    ];
@endphp

<!-- Tracking barcodes -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>

<style>
    .fm-bubble {
        position: absolute; bottom: -80px; border-radius: 9999px; pointer-events: none;
        background: radial-gradient(circle at 30% 28%, rgba(255,255,255,.95), rgba(255,255,255,.4) 20%, rgba(125,211,252,.16) 58%, rgba(14,165,198,.26));
        border: 1px solid rgba(255,255,255,.8);
        box-shadow: inset 0 -6px 12px rgba(14,165,198,.16);
        animation: fmRise var(--dur, 16s) ease-in-out infinite;
        will-change: transform;
    }
    @keyframes fmRise {
        0%   { transform: translate3d(0, 0, 0) scale(.7); opacity: 0; }
        10%  { opacity: .95; }
        50%  { transform: translate3d(14px, calc(var(--rise, -420px) * .5), 0) scale(1); }
        90%  { opacity: .6; }
        100% { transform: translate3d(-8px, var(--rise, -420px), 0) scale(1.05); opacity: 0; }
    }
    .fm-wave-wrap { overflow: hidden; line-height: 0; height: clamp(24px, 4vw, 44px); }
    .fm-wave { width: 200%; height: 100%; animation: fmWave 18s linear infinite; }
    @keyframes fmWave { to { transform: translateX(-50%); } }
    @media (prefers-reduced-motion: reduce) {
        .fm-bubble, .fm-wave { animation: none !important; }
        .fm-bubble { display: none; }
    }
</style>

<div class="w-full min-h-screen bg-[#F4FBFD] text-[#14163F] antialiased pb-16" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">

    <!-- Toast -->
    <div id="toast" class="hidden fixed top-6 right-6 z-[95] max-w-sm items-center gap-3 px-4 py-3 rounded-[3px] shadow-lg border bg-white">
        <p id="toastMessage" class="text-sm font-medium"></p>
    </div>

    <!-- ================= HEADER BAND ================= -->
    <header class="relative overflow-hidden bg-gradient-to-b from-[#E3F6FB] via-[#F0FAFD] to-[#F4FBFD] pt-24 sm:pt-28 pb-16 sm:pb-20">
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            @foreach ($bubbles as [$bx, $bs, $bd, $bl, $extra])
                <span class="fm-bubble {{ $extra ? 'hidden sm:block' : '' }}" style="left: {{ $bx }}%; width: {{ $bs }}px; height: {{ $bs }}px; --dur: {{ $bd }}s; --rise: -420px; animation-delay: -{{ $bl }}s;"></span>
            @endforeach
        </div>

        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-end justify-between gap-5">
            <div>
                <p class="{{ $label }}">Customer dashboard</p>
                <h1 class="mt-2 font-extrabold tracking-[-0.03em] leading-[1.06] text-[#14163F]" style="font-size: clamp(1.8rem, 6vw, 3rem);">
                    {{ $greeting }}, <span class="text-[#0B8DB5]">{{ $firstName }}</span>
                </h1>
                <p class="mt-2 text-base text-[#14163F]/65">Track your orders, manage your account and earn rewards.</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="/orders/new" id="tour-new-order" class="{{ $btnPrimary }}">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    New order
                </a>

                <div id="tour-profile" class="flex items-center gap-2">
                    <button type="button" onclick="openModal('settingsDrawer')" title="Profile settings" aria-label="Profile settings" class="{{ $iconBtn }} hover:border-[#0EA5C6]">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 4-7 8-7s8 3 8 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <button type="button" onclick="handleLogout()" title="Sign out" aria-label="Sign out" class="{{ $iconBtn }} hover:bg-red-50 hover:text-red-600 hover:border-red-300">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="absolute bottom-0 inset-x-0">{!! $wave('#F4FBFD') !!}</div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 space-y-6">

        @unless ($isVerified)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-[3px] border border-amber-200 bg-amber-50 px-4 py-3">
                <p class="text-sm text-amber-800">Verify your email address to unlock online pickup requests.</p>
                <button type="button" onclick="openModal('verificationModal')" class="text-sm font-semibold text-amber-800 underline underline-offset-2 text-left">Send verification link</button>
            </div>
        @endunless

        <!-- ================= SUMMARY ================= -->
        <section id="tour-stats" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="{{ $card }} p-5 border-t-2 border-t-[#0EA5C6]/50">
                <p class="{{ $label }}">Active orders</p>
                <p class="mt-3 font-extrabold tracking-[-0.03em] leading-none tabular-nums text-[#14163F]" style="font-size: clamp(2rem, 5vw, 2.6rem);">{{ $activeOrders->count() }}</p>
                <p class="text-xs text-[#14163F]/55 mt-3">
                    @if ($activeOrders->count() > 0)
                        <a href="#tour-active" class="font-semibold text-[#0B8DB5] hover:underline">View progress</a>
                    @else
                        Nothing in progress
                    @endif
                </p>
            </div>

            <div class="{{ $card }} p-5 border-t-2 border-t-[#0EA5C6]/50">
                <p class="{{ $label }}">Total orders</p>
                <p class="mt-3 font-extrabold tracking-[-0.03em] leading-none tabular-nums text-[#14163F]" style="font-size: clamp(2rem, 5vw, 2.6rem);">{{ $orders->count() }}</p>
                <p class="text-xs text-[#14163F]/55 mt-3">{{ $completedOrders->count() }} completed</p>
            </div>

            <div class="{{ $card }} p-5 border-t-2 border-t-[#0EA5C6]/50">
                <div class="flex items-center justify-between">
                    <p class="{{ $label }}">Loyalty points</p>
                    @if ($canRedeemPoints)
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-[2px]">Redeemable</span>
                    @endif
                </div>
                <p class="mt-3 font-extrabold tracking-[-0.03em] leading-none tabular-nums text-[#14163F]" style="font-size: clamp(2rem, 5vw, 2.6rem);">{{ number_format($loyaltyPoints) }}</p>
                <div class="mt-3 h-1.5 w-full rounded-full bg-[#14163F]/10 overflow-hidden">
                    <div class="h-full rounded-full bg-[#0EA5C6]" style="width: {{ $loyaltyPct }}%"></div>
                </div>
                <p class="text-xs text-[#14163F]/55 mt-2 tabular-nums">
                    @if ($canRedeemPoints && $isVerified)
                        Worth KES {{ number_format($pointsWorthKsh, 2) }}.
                        <a href="/orders/new?redeem=true" class="font-semibold text-[#0B8DB5] hover:underline">Redeem on your next order</a>
                    @elseif ($canRedeemPoints)
                        Verify your email to redeem points.
                    @else
                        {{ number_format($remainingPointsForReward) }} more points to unlock redemption (KES 200).
                    @endif
                </p>
            </div>
        </section>

        <!-- ================= ACTIVE ORDERS ================= -->
        <section id="tour-active" class="{{ $card }} overflow-hidden scroll-mt-28">
            <div class="px-5 sm:px-6 py-4 border-b border-[#DDEFF6] flex items-center justify-between">
                <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Active orders</h2>
                <span class="text-xs font-semibold text-[#0B7A9E] bg-[#E6F7FC] px-2.5 py-1 rounded-[2px]">{{ $activeOrders->count() }} in progress</span>
            </div>

            @if ($activeOrders->isEmpty())
                <div class="text-center py-14 px-4">
                    <p class="text-base font-extrabold tracking-tight text-[#14163F]">No active orders</p>
                    <p class="text-sm text-[#14163F]/60 mt-1">When you place an order, you can follow it here step by step.</p>
                    <a href="/orders/new" class="{{ $btnPrimary }} mt-5">Start a new order</a>
                </div>
            @else
                <div class="divide-y divide-[#DDEFF6]">
                    @foreach ($activeOrders as $order)
                        @php
                            $online    = $isOnline($order);
                            $stepList  = $online ? $onlineSteps : $storeSteps;
                            $count     = count($stepList);
                            $current   = $stageIndex($order, $online);
                            $half      = round(50 / $count, 2);
                            $fill      = round(($current / ($count - 1)) * (100 - 2 * $half), 2);
                            $isReady   = $current === $count - 1;
                            $when      = $formatWhen($order->collection_time ?? null);
                            $address   = $pickupAddress($order);
                            $delivery  = ($order->delivery_method ?? 'delivery') === 'delivery';
                            $unpaid    = ($order->payment_status ?? '') !== 'paid';
                            $dueText   = $unpaid && ($order->payment_method ?? '') === 'pay_on_delivery'
                                ? ' Amount due on handover: KES ' . number_format($order->total_amount) . '.' : '';

                            if ($online && $current === 0) {
                                $note = 'Pickup scheduled' . ($when ? ' for ' . $when : '') . '. Our rider will collect your items' . ($address ? ' from ' . $address : '') . '. This page updates once they have been picked up.';
                            } elseif ($online && $current === 1) {
                                $note = 'Your items have been collected and are being checked in at our store.';
                            } elseif ($isReady) {
                                $note = ($online && $delivery ? 'Your order is ready. Our rider will bring it to you.' : 'Your order is ready for collection at our store.') . $dueText;
                            } elseif (! $online && $current === 0) {
                                $note = 'We have received your items at the store and will start cleaning shortly.';
                            } else {
                                $note = 'Your items are being cleaned. Current stage: ' . $stepList[$current] . '.';
                            }
                        @endphp

                        <article class="p-5 sm:p-6">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-extrabold tracking-tight text-[#14163F]">Order #{{ $order->order_number }}</h3>
                                        <span class="text-[10px] font-semibold uppercase tracking-wider border px-2 py-0.5 rounded-[2px] {{ $statusBadge($order->status) }}">{{ $statusLabel($order, $online) }}</span>
                                    </div>
                                    <p class="text-xs text-[#14163F]/55 mt-1.5">
                                        {{ $order->item_count }} {{ \Illuminate\Support\Str::plural('item', $order->item_count) }}
                                        <span class="mx-1">&middot;</span> Placed {{ date('d M Y', strtotime($order->created_at)) }}
                                        <span class="mx-1">&middot;</span> {{ $online ? 'Pickup and delivery' : 'Store drop-off' }}
                                    </p>
                                </div>
                                <div class="sm:text-right">
                                    <p class="text-xl font-extrabold tracking-tight text-[#14163F] tabular-nums">KES {{ number_format($order->total_amount) }}</p>
                                    <p class="text-xs mt-0.5 font-medium {{ ! $unpaid ? 'text-emerald-600' : 'text-[#14163F]/55' }}">{{ $paymentText($order) }}</p>
                                </div>
                            </div>

                            <!-- Progress -->
                            <div class="relative mt-7">
                                <div class="absolute top-[11px] h-px bg-[#14163F]/15" style="left: {{ $half }}%; right: {{ $half }}%;"></div>
                                <div class="absolute top-[11px] h-px bg-[#0EA5C6] transition-all duration-500" style="left: {{ $half }}%; width: {{ $fill }}%;"></div>

                                <div class="relative grid" style="grid-template-columns: repeat({{ $count }}, minmax(0, 1fr));">
                                    @foreach ($stepList as $i => $step)
                                        @php $done = $current > $i; $now = $current === $i; @endphp
                                        <div class="flex flex-col items-center gap-2 text-center">
                                            <div class="w-[22px] h-[22px] rounded-full flex items-center justify-center border
                                                {{ $done ? 'bg-[#0B8DB5] border-[#0B8DB5] text-white'
                                                    : ($now ? 'bg-white border-[#0EA5C6] ring-4 ring-[#0EA5C6]/20' : 'bg-white border-[#14163F]/20') }}">
                                                @if ($done)
                                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                                @elseif ($now)
                                                    <span class="w-2 h-2 rounded-full bg-[#0EA5C6] animate-pulse"></span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] sm:text-xs leading-tight {{ $now ? 'font-bold text-[#14163F]' : ($done ? 'font-medium text-[#14163F]/70' : 'text-[#14163F]/40') }}">{{ $step }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- What is happening now -->
                            <div class="mt-6 rounded-[3px] border border-[#BFE6F2] bg-[#F4FBFD] px-4 py-3">
                                <p class="text-sm text-[#14163F]/80 leading-relaxed">{{ $note }}</p>
                            </div>

                            @if ($isReady && ! empty($order->tracking_barcode))
                                <div class="mt-4 border border-emerald-200 bg-emerald-50/60 rounded-[3px] p-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                                    <div>
                                        <p class="text-sm font-bold text-emerald-800">Handover barcode</p>
                                        <p class="text-xs text-emerald-700/80 mt-0.5">Show this at the counter or to our rider.</p>
                                    </div>
                                    <div class="bg-white p-2.5 rounded-[3px] border border-emerald-100 shrink-0">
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
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- ================= HISTORY & REVIEWS ================= -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Order history -->
            <div class="{{ $card }} overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-[#DDEFF6]">
                    <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Order history</h2>
                </div>

                @if ($historyOrders->isEmpty())
                    <p class="text-sm text-[#14163F]/55 text-center py-12 px-4">Completed orders will appear here.</p>
                @else
                    <ul class="divide-y divide-[#DDEFF6] max-h-80 overflow-y-auto">
                        @foreach ($historyOrders as $order)
                            <li class="px-5 sm:px-6 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-bold text-[#14163F]">#{{ $order->order_number }}</p>
                                        <span class="text-[10px] font-semibold uppercase tracking-wider border px-1.5 py-0.5 rounded-[2px] {{ $statusBadge($order->status) }}">{{ $order->status === 'cancelled' ? 'Cancelled' : 'Delivered' }}</span>
                                    </div>
                                    <p class="text-xs text-[#14163F]/55 mt-0.5">{{ date('d M Y', strtotime($order->created_at)) }} &middot; KES {{ number_format($order->total_amount) }}</p>
                                </div>

                                @if ($order->status === 'delivered')
                                    @if (in_array($order->id, $reviewedOrderIds))
                                        <span class="text-xs text-[#14163F]/40">Reviewed</span>
                                    @else
                                        <button type="button"
                                            data-order-id="{{ $order->id }}"
                                            data-order-number="{{ $order->order_number }}"
                                            onclick="openReviewModal(this.dataset.orderId, this.dataset.orderNumber)"
                                            class="text-xs font-semibold text-[#14163F] border border-[#14163F]/20 px-3 py-1.5 rounded-[3px] hover:border-[#0EA5C6] hover:text-[#0B8DB5] transition-colors">
                                            Rate
                                        </button>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <!-- Reviews -->
            <div class="{{ $card }} overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-[#DDEFF6] flex items-center justify-between">
                    <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Your reviews</h2>
                    <button type="button" onclick="openReviewModal('', '')" class="text-xs font-semibold text-[#0B8DB5] hover:underline">Write a review</button>
                </div>

                @if ($reviews->isEmpty())
                    <p class="text-sm text-[#14163F]/55 text-center py-12 px-4">You haven't left a review yet.</p>
                @else
                    <ul class="divide-y divide-[#DDEFF6] max-h-80 overflow-y-auto">
                        @foreach ($reviews as $rev)
                            <li class="px-5 sm:px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-0.5 text-[#0EA5C6]" aria-label="{{ $rev->rating }} out of 5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="w-3.5 h-3.5 fill-current {{ $i <= $rev->rating ? '' : 'text-[#14163F]/15' }}" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg>
                                        @endfor
                                    </div>
                                    <span class="text-xs text-[#14163F]/40">{{ date('d M Y', strtotime($rev->created_at)) }}</span>
                                </div>
                                @if ($rev->order_number)
                                    <p class="text-xs text-[#14163F]/55 mt-1.5">Order #{{ $rev->order_number }}</p>
                                @endif
                                <p class="text-sm text-[#14163F]/75 mt-1.5 leading-relaxed">{{ $rev->comment ?: 'No comment provided.' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <!-- ================= REFERRAL ================= -->
        <section id="tour-referral" class="relative overflow-hidden rounded-[3px] bg-[#14163F] text-white p-5 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5">
            <span class="fm-bubble" style="left: 6%; width: 28px; height: 28px; --dur: 12s; --rise: -200px; opacity: .5;" aria-hidden="true"></span>
            <span class="fm-bubble" style="left: 46%; width: 18px; height: 18px; --dur: 15s; --rise: -200px; animation-delay: -5s; opacity: .5;" aria-hidden="true"></span>
            <div class="relative max-w-lg">
                <h2 class="text-lg font-extrabold tracking-tight">Invite friends, earn points</h2>
                <p class="text-sm text-white/70 mt-1 leading-relaxed">
                    Share your code. When a friend signs up with it, you earn bonus loyalty points for your next wash.
                </p>
            </div>
            <div class="relative flex flex-wrap items-center gap-2 shrink-0">
                <span id="referralCode" class="font-mono text-sm tracking-[0.2em] font-semibold text-white border border-white/30 bg-white/10 px-4 h-11 inline-flex items-center rounded-[3px]">{{ $customer->referral_code ?? '------' }}</span>
                <button type="button" id="referralBtn" onclick="copyReferral()" class="text-sm font-semibold border border-white/35 text-white hover:bg-white hover:text-[#14163F] px-4 h-11 rounded-[3px] transition-colors">Copy</button>
                <a href="{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="{{ $btnPrimary }}">Share on WhatsApp</a>
            </div>
        </section>

        <!-- ================= HELP & TIPS (collapsible) ================= -->
        <details id="tour-tips" class="group {{ $card }} overflow-hidden scroll-mt-28">
            <summary class="list-none cursor-pointer select-none px-5 sm:px-6 py-4 flex items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
                <div>
                    <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Help and tips</h2>
                    <p class="text-xs text-[#14163F]/55 mt-0.5">How the dashboard works, and a replay of the welcome tour.</p>
                </div>
                <svg class="w-4 h-4 text-[#0B8DB5] shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </summary>

            <div class="border-t border-[#DDEFF6]">
                <div class="px-5 sm:px-6 py-3 flex items-center justify-between gap-3 bg-[#F4FBFD]">
                    <p class="text-xs text-[#14163F]/60">New here? Take the guided tour again.</p>
                    <button type="button" id="replayTourBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14163F] border border-[#14163F]/20 hover:border-[#0EA5C6] hover:text-[#0B8DB5] bg-white px-3 py-1.5 rounded-[3px] transition-colors">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3" stroke-linejoin="round" /></svg>
                        Replay the tour
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-px bg-[#DDEFF6]">
                    @foreach ($tips as $n => $tip)
                        <div class="bg-white p-5 sm:p-6 flex gap-4">
                            <span class="w-10 h-10 rounded-[3px] bg-[#E6F7FC] border border-[#DDEFF6] text-[#0B8DB5] flex items-center justify-center shrink-0">
                                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{!! $tip['icon'] !!}</svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold tracking-tight text-[#14163F]">{{ $tip['title'] }}</h3>
                                <p class="text-sm text-[#14163F]/65 mt-1 leading-relaxed">{{ $tip['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>
    </main>

    <!-- ================= FIRST-LOGIN TOUR ================= -->
    <div id="tourOverlay" class="hidden fixed inset-0 z-[90]" role="dialog" aria-modal="true" aria-labelledby="tourTitle">
        <div id="tourHighlight" class="absolute rounded-[3px] pointer-events-none transition-all duration-300 ease-out" style="box-shadow: 0 0 0 9999px rgba(20, 22, 63, 0.75);"></div>

        <div id="tourPopover" class="absolute bg-white rounded-[3px] shadow-2xl border border-[#BFE6F2] p-5" style="width: min(360px, calc(100vw - 24px));">
            <div class="flex items-center justify-between mb-2">
                <span id="tourCounter" class="text-[11px] font-semibold uppercase tracking-wider text-[#0B7A9E]"></span>
                <button type="button" id="tourSkip" class="text-xs text-[#14163F]/45 hover:text-[#14163F]">Skip tour</button>
            </div>
            <h3 id="tourTitle" class="text-base font-extrabold tracking-tight text-[#14163F]"></h3>
            <p id="tourBody" class="text-sm text-[#14163F]/70 mt-1.5 leading-relaxed"></p>

            <div class="mt-5 flex items-center justify-between gap-3">
                <div id="tourDots" class="flex items-center gap-1.5"></div>
                <div class="flex items-center gap-2">
                    <button type="button" id="tourBack" class="text-sm font-semibold text-[#14163F]/70 px-3 py-2 rounded-[3px] hover:bg-[#F4FBFD] transition-colors">Back</button>
                    <button type="button" id="tourNext" class="text-sm font-semibold bg-[#F97316] hover:bg-[#EA580C] text-white px-4 py-2 rounded-[3px] transition-colors">Next</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODALS ================= -->

    <!-- Review -->
    <div id="reviewModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-[#14163F]/70 p-4">
        <div class="bg-white rounded-[3px] shadow-2xl w-full max-w-md">
            <div class="px-6 py-4 border-b border-[#DDEFF6] flex items-center justify-between">
                <h3 id="reviewTitle" class="text-base font-extrabold tracking-tight text-[#14163F]">Rate our service</h3>
                <button type="button" onclick="closeModal('reviewModal')" aria-label="Close" class="text-[#14163F]/40 hover:text-[#14163F]">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>
            <form id="reviewForm" class="p-6 space-y-5">
                @csrf
                <input type="hidden" id="reviewOrderId" name="order_id" value="">
                <div>
                    <label class="{{ $label }} block mb-2">Rating</label>
                    <select name="rating" class="{{ $field }}">
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Good</option>
                        <option value="3">3 - Average</option>
                        <option value="2">2 - Poor</option>
                        <option value="1">1 - Very poor</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }} block mb-2">Comment <span class="normal-case font-normal tracking-normal">(optional)</span></label>
                    <textarea name="comment" rows="4" maxlength="1000" class="{{ $field }} resize-none" placeholder="Tell us what went well or what we can improve."></textarea>
                </div>
                <div class="flex gap-3 pt-1">
                    <button type="button" onclick="closeModal('reviewModal')" class="flex-1 h-11 border border-[#14163F]/20 text-[#14163F] text-sm font-semibold rounded-[3px] hover:border-[#0EA5C6] transition-colors">Cancel</button>
                    <button type="submit" id="reviewSubmitBtn" class="flex-1 h-11 bg-[#14163F] hover:bg-[#0B8DB5] text-white text-sm font-semibold rounded-[3px] transition-colors disabled:opacity-60">Submit review</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Verification -->
    <div id="verificationModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-[#14163F]/70 p-4">
        <div class="bg-white rounded-[3px] shadow-2xl w-full max-w-sm p-6 text-center">
            <h3 class="text-lg font-extrabold tracking-tight text-[#14163F]">Verify your email</h3>
            <p class="text-sm text-[#14163F]/65 mt-2 leading-relaxed">
                We'll send a verification link to <strong class="text-[#14163F]">{{ $customer->email }}</strong>. Verifying unlocks online pickup requests.
            </p>
            <div class="mt-6 space-y-2">
                <button type="button" onclick="resendVerification()" id="resendBtn" class="w-full h-11 bg-[#14163F] hover:bg-[#0B8DB5] text-white text-sm font-semibold rounded-[3px] transition-colors disabled:opacity-60">Send verification link</button>
                <button type="button" onclick="closeModal('verificationModal')" class="w-full h-11 text-sm font-semibold text-[#14163F]/70 rounded-[3px] hover:bg-[#F4FBFD] transition-colors">Close</button>
            </div>
        </div>
    </div>

    <!-- Settings drawer -->
    <div id="settingsDrawer" class="hidden fixed inset-0 z-[70] justify-end bg-[#14163F]/70">
        <div class="bg-white w-full max-w-md h-full shadow-2xl flex flex-col">
            <div class="px-6 py-4 border-b border-[#DDEFF6] flex items-center justify-between bg-gradient-to-b from-[#E3F6FB] to-white">
                <h2 class="text-base font-extrabold tracking-tight text-[#14163F]">Profile settings</h2>
                <button type="button" onclick="closeModal('settingsDrawer')" aria-label="Close" class="text-[#14163F]/40 hover:text-[#14163F]">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M18 6L6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
            </div>

            <form id="profileForm" class="flex-1 overflow-y-auto p-6 space-y-5">
                @csrf
                <div>
                    <label class="{{ $label }} block mb-2">Full name</label>
                    <input type="text" name="name" required maxlength="100" value="{{ $customer->name }}" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }} block mb-2">Phone number</label>
                    <input type="tel" name="phone" required maxlength="20" value="{{ $customer->phone }}" class="{{ $field }}" />
                </div>
                <div>
                    <label class="{{ $label }} block mb-2">Email address</label>
                    <input type="email" name="email" maxlength="255" value="{{ $customer->email }}" class="{{ $field }}" />
                    <p class="text-xs text-[#14163F]/55 mt-1.5">Changing your email means you'll need to verify it again.</p>
                </div>

                <div class="pt-5 border-t border-[#DDEFF6]">
                    <h3 class="text-sm font-bold tracking-tight text-[#14163F] mb-1">Change password</h3>
                    <p class="text-xs text-[#14163F]/55 mb-4">Leave these blank to keep your current password.</p>
                    <div class="space-y-3">
                        <input type="password" name="current_password" autocomplete="current-password" placeholder="Current password" class="{{ $field }}" />
                        <input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="64" placeholder="New password (min. 8 characters)" class="{{ $field }}" />
                        <input type="password" name="new_password_confirmation" autocomplete="new-password" placeholder="Confirm new password" class="{{ $field }}" />
                    </div>
                </div>

                <p id="profileError" class="hidden text-sm text-red-600"></p>

                <button type="submit" id="profileSubmitBtn" class="w-full h-11 bg-[#14163F] hover:bg-[#0B8DB5] text-white text-sm font-semibold rounded-[3px] transition-colors disabled:opacity-60">Save changes</button>
            </form>
        </div>
    </div>
</div>

<script>
    // ---------- Helpers ----------
    const csrf = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_token"]')?.value
        || '';

    function firstError(data, fallback) {
        if (data && data.errors) {
            const first = Object.values(data.errors).flat()[0];
            if (first) return first;
        }
        return (data && data.message) || fallback;
    }

    async function api(path, method, body) {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf()
        };
        if (body) headers['Content-Type'] = 'application/json';

        const res = await fetch(path, {
            method: method || 'GET',
            headers: headers,
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : null
        });

        let data = {};
        try { data = await res.json(); } catch (_) { /* non-JSON response */ }

        if (res.status === 401) {
            window.location.href = '/login';
            throw new Error('Please sign in again.');
        }
        if (!res.ok) {
            const message = res.status === 419
                ? 'Your session expired. Please refresh the page and try again.'
                : firstError(data, 'Something went wrong (' + res.status + ').');
            throw new Error(message);
        }
        return data;
    }

    let toastTimer = null;
    function showToast(message, isError) {
        const toast = document.getElementById('toast');
        toast.className = 'flex fixed top-6 right-6 z-[95] max-w-sm items-center gap-3 px-4 py-3 rounded-[3px] shadow-lg border bg-white '
            + (isError ? 'border-red-200 text-red-700' : 'border-[#BFE6F2] text-[#0B7A9E]');
        document.getElementById('toastMessage').textContent = message;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.className = 'hidden'; }, 4500);
    }

    function openModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') ['reviewModal', 'verificationModal', 'settingsDrawer'].forEach(closeModal);
    });

    // ---------- Barcodes ----------
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof JsBarcode !== 'undefined') {
            try { JsBarcode('.barcode-svg').init(); } catch (_) { /* no barcodes on page */ }
        }
    });

    // ---------- Referral ----------
    async function copyReferral() {
        const code = document.getElementById('referralCode').textContent.trim();
        const btn = document.getElementById('referralBtn');
        try {
            await navigator.clipboard.writeText(code);
            btn.textContent = 'Copied';
        } catch (_) {
            btn.textContent = 'Press Ctrl+C';
            const range = document.createRange();
            range.selectNodeContents(document.getElementById('referralCode'));
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        }
        setTimeout(() => { btn.textContent = 'Copy'; }, 2000);
    }

    // ---------- Reviews ----------
    function openReviewModal(orderId, orderNumber) {
        document.getElementById('reviewOrderId').value = orderId || '';
        document.getElementById('reviewTitle').textContent = orderId ? 'Review order #' + orderNumber : 'Rate our service';
        openModal('reviewModal');
    }

    document.getElementById('reviewForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('reviewSubmitBtn');
        const fd = new FormData(this);

        btn.disabled = true;
        btn.textContent = 'Submitting...';

        try {
            await api('/api/customer/reviews', 'POST', {
                order_id: fd.get('order_id') ? Number(fd.get('order_id')) : null,
                rating: Number(fd.get('rating')),
                comment: fd.get('comment') || null
            });
            showToast('Thank you for your review!');
            setTimeout(() => window.location.reload(), 700);
        } catch (err) {
            showToast(err.message, true);
            btn.disabled = false;
            btn.textContent = 'Submit review';
        }
    });

    // ---------- Profile ----------
    document.getElementById('profileForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('profileSubmitBtn');
        const errorEl = document.getElementById('profileError');
        const fd = new FormData(this);
        errorEl.classList.add('hidden');

        const newPassword = fd.get('new_password') || '';
        if (newPassword && newPassword !== fd.get('new_password_confirmation')) {
            errorEl.textContent = 'The new passwords do not match.';
            errorEl.classList.remove('hidden');
            return;
        }
        if (newPassword && !fd.get('current_password')) {
            errorEl.textContent = 'Enter your current password to set a new one.';
            errorEl.classList.remove('hidden');
            return;
        }

        const payload = {
            name: (fd.get('name') || '').trim(),
            phone: (fd.get('phone') || '').trim(),
            email: (fd.get('email') || '').trim() || null
        };
        if (newPassword) {
            payload.current_password = fd.get('current_password');
            payload.password = newPassword;
        }

        btn.disabled = true;
        btn.textContent = 'Saving...';

        try {
            await api('/api/customer/profile', 'PUT', payload);
            showToast('Profile updated.');
            setTimeout(() => window.location.reload(), 700);
        } catch (err) {
            errorEl.textContent = err.message;
            errorEl.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = 'Save changes';
        }
    });

    // ---------- Email verification ----------
    async function resendVerification() {
        const btn = document.getElementById('resendBtn');
        btn.disabled = true;
        btn.textContent = 'Sending...';
        try {
            const data = await api('/api/customer/email/resend', 'POST');
            showToast(data.message || 'Verification link sent. Check your inbox.');
            closeModal('verificationModal');
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send verification link';
        }
    }

    // ---------- Logout ----------
    async function handleLogout() {
        try {
            await fetch('/api/customer/logout', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                credentials: 'same-origin'
            });
        } catch (_) { /* leave anyway */ }
        try { localStorage.removeItem('auth_token'); localStorage.removeItem('customer_data'); } catch (_) {}
        window.location.href = '/login';
    }

    // ---------- Welcome tour + collapsible tips ----------
    (function () {
        const CUSTOMER_ID = @json($customer->id);
        const FIRST_NAME  = @json($firstName);
        const TOUR_KEY    = 'freshmark_tour_done_' + CUSTOMER_ID;

        const tipsPanel = document.getElementById('tour-tips');

        // The tips panel is open for first-time visitors and stays closed once the tour has been seen
        let tourSeen = true;
        try { tourSeen = !!localStorage.getItem(TOUR_KEY); } catch (_) { tourSeen = true; }
        tipsPanel.open = !tourSeen;

        const steps = [
            { target: null,              title: 'Welcome to FreshMark, ' + FIRST_NAME + '!', body: 'Take a quick tour of your dashboard. You can skip it at any time and replay it later from Help and tips.' },
            { target: '#tour-new-order', title: 'Start a new order',        body: 'Every order begins here. Pick your garments, choose a pickup time and address, and we will collect them.' },
            { target: '#tour-stats',     title: 'Your numbers at a glance', body: 'See your active orders, your total orders, and your loyalty points with progress towards your next reward.' },
            { target: '#tour-active',    title: 'Track every order',        body: 'Online orders show Requested, Picked up, Washing, Drying, Ironing and Ready. Store drop-offs start at Received. A barcode appears when your order is ready.' },
            { target: '#tour-referral',  title: 'Share and earn',           body: 'Send your referral code to friends. When they sign up with it, you earn bonus loyalty points.' },
            { target: '#tour-tips',      title: 'Help is always here',      body: 'This panel collapses after the tour. Open it any time to read the tips or replay this tour.' },
            { target: '#tour-profile',   title: 'Profile and sign out',     body: 'Update your phone, email or password with the person icon, and sign out with the arrow icon. That is it, enjoy!' }
        ];

        const $ = (id) => document.getElementById(id);
        const overlay = $('tourOverlay'), hl = $('tourHighlight'), pop = $('tourPopover');
        let idx = 0, running = false;

        function markDone() { try { localStorage.setItem(TOUR_KEY, '1'); } catch (_) { /* storage blocked */ } }

        function renderDots() {
            $('tourDots').innerHTML = steps.map((_, i) =>
                '<span class="h-1.5 rounded-full transition-all ' + (i === idx ? 'w-4 bg-[#0EA5C6]' : 'w-1.5 bg-[#14163F]/20') + '"></span>'
            ).join('');
        }

        function place() {
            if (!running) return;
            const step = steps[idx];
            const vw = window.innerWidth, vh = window.innerHeight;
            const popW = pop.offsetWidth, popH = pop.offsetHeight;

            const el = step.target ? document.querySelector(step.target) : null;
            if (!el) {
                hl.style.left = (vw / 2) + 'px'; hl.style.top = (vh / 2) + 'px';
                hl.style.width = '0px'; hl.style.height = '0px';
                pop.style.left = Math.max(12, (vw - popW) / 2) + 'px';
                pop.style.top = Math.max(12, (vh - popH) / 2) + 'px';
                return;
            }

            const r = el.getBoundingClientRect();
            const pad = 8;
            hl.style.left = (r.left - pad) + 'px';
            hl.style.top = (r.top - pad) + 'px';
            hl.style.width = (r.width + pad * 2) + 'px';
            hl.style.height = (r.height + pad * 2) + 'px';

            let top;
            if (r.bottom + pad + 14 + popH <= vh - 12) top = r.bottom + pad + 14;
            else if (r.top - pad - 14 - popH >= 12) top = r.top - pad - 14 - popH;
            else top = Math.max(12, (vh - popH) / 2);
            pop.style.top = top + 'px';
            pop.style.left = Math.min(Math.max(12, r.left), Math.max(12, vw - popW - 12)) + 'px';
        }

        function show() {
            const step = steps[idx];
            $('tourCounter').textContent = 'Step ' + (idx + 1) + ' of ' + steps.length;
            $('tourTitle').textContent = step.title;
            $('tourBody').textContent = step.body;
            $('tourBack').classList.toggle('invisible', idx === 0);
            $('tourNext').textContent = idx === steps.length - 1 ? 'Got it' : (idx === 0 ? 'Start tour' : 'Next');
            renderDots();

            const el = step.target ? document.querySelector(step.target) : null;
            if (el) el.scrollIntoView({ block: 'center' });
            requestAnimationFrame(() => requestAnimationFrame(place));
            $('tourNext').focus({ preventScroll: true });
        }

        function end() {
            running = false;
            overlay.classList.add('hidden');
            markDone();
            tipsPanel.open = false;          // collapse the tips once the tour is finished or skipped
            window.scrollTo({ top: 0 });
        }

        function start() {
            idx = 0;
            running = true;
            overlay.classList.remove('hidden');
            show();
        }

        $('tourNext').addEventListener('click', () => { if (idx >= steps.length - 1) end(); else { idx++; show(); } });
        $('tourBack').addEventListener('click', () => { if (idx > 0) { idx--; show(); } });
        $('tourSkip').addEventListener('click', end);
        $('replayTourBtn').addEventListener('click', start);

        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, { passive: true });
        document.addEventListener('keydown', (e) => {
            if (!running) return;
            if (e.key === 'Escape') end();
            if (e.key === 'ArrowRight') $('tourNext').click();
            if (e.key === 'ArrowLeft') $('tourBack').click();
        });

        // Auto-start once, the first time this customer opens the dashboard in this browser
        window.addEventListener('load', () => {
            if (!tourSeen) setTimeout(start, 700);
        });
    })();
</script>

</x-layouts.app>