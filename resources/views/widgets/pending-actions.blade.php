@php
    $period = app(\App\Services\Reports\ReportsService::class)->period('this_month');
    $from = $period['from'];
    $to = $period['to'];

    $failedPayments = \App\Models\Payment::where('status', 'failed')->count();
    $pendingOrders = \App\Models\Order::whereIn('status', ['pending', 'awaiting_payment'])->count();
    $pendingTracking = \App\Models\Order::where('shipping_method', '!=', null)->whereNull('tracking_number')->whereNotIn('status', ['pending', 'cancelled', 'completed', 'delivered'])->count();
    $pendingReviews = \App\Models\Review::where('status', 'pending')->count();
    $todayAppts = \App\Models\Appointment::whereDate('starts_at', now()->toDateString())->whereNotIn('status', ['cancelled', 'no_show'])->count();
    $products = \App\Models\Product::with('meta')->get();
    $lowStock = $products->filter(fn ($p) => $p->availableQuantity() !== null && $p->availableQuantity() > 0 && $p->availableQuantity() <= (float) ($p->meta?->low_stock_amount ?? $p->low_stock_threshold ?? 10))->count();
    $outOfStock = $products->filter(fn ($p) => $p->availableQuantity() !== null && $p->availableQuantity() <= 0)->count();
    $totalFailed = $failedPayments + $pendingOrders + $pendingTracking + $pendingReviews + $todayAppts + $lowStock + $outOfStock;
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Requires Attention</h3>
    @if ($totalFailed > 0)
        <div class="space-y-2 text-sm">
            @if ($failedPayments)
                <a href="{{ route('store.payments.transactions', ['filterStatus' => 'failed']) }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-red-500">●</span> <span>{{ $failedPayments }} failed payments</span>
                </a>
            @endif
            @if ($pendingOrders)
                <a href="{{ route('store.orders', ['filterStatus' => 'pending']) }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-orange-500">●</span> <span>{{ $pendingOrders }} orders awaiting payment</span>
                </a>
            @endif
            @if ($pendingTracking)
                <a href="{{ route('store.orders') }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-orange-500">●</span> <span>{{ $pendingTracking }} orders awaiting tracking</span>
                </a>
            @endif
            @if ($lowStock)
                <a href="{{ route('store.inventory') }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-yellow-500">●</span> <span>{{ $lowStock }} products low in stock</span>
                </a>
            @endif
            @if ($outOfStock)
                <a href="{{ route('store.inventory') }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-yellow-500">●</span> <span>{{ $outOfStock }} products out of stock</span>
                </a>
            @endif
            @if ($pendingReviews)
                <a href="{{ route('store.reviews') }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-yellow-500">●</span> <span>{{ $pendingReviews }} reviews pending approval</span>
                </a>
            @endif
            @if ($todayAppts)
                <a href="{{ route('appointments') }}" class="flex items-center gap-2 text-gray-700 dark:text-gray-300 hover:underline">
                    <span class="text-yellow-500">●</span> <span>{{ $todayAppts }} appointments today</span>
                </a>
            @endif
        </div>
    @else
        <p class="text-sm text-green-600 dark:text-green-400">All clear — nothing requires attention.</p>
    @endif
</div>
