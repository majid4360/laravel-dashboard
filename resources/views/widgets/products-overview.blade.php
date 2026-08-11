@php
    $total = \App\Models\Product::count();
    $active = \App\Models\Product::where('status', 'active')->count();
    $products = \App\Models\Product::with('meta')->get();
    $lowStock = $products->filter(fn ($p) => $p->availableQuantity() !== null && $p->availableQuantity() > 0 && $p->availableQuantity() <= (float) ($p->meta?->low_stock_amount ?? $p->low_stock_threshold ?? 10))->count();
    $outOfStock = $products->filter(fn ($p) => $p->availableQuantity() !== null && $p->availableQuantity() <= 0)->count();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Active Products</h3>
    <div class="text-3xl font-bold text-gray-800 dark:text-white/90">{{ number_format($active) }}</div>
    <div class="text-sm text-gray-500 mt-1">{{ $total }} total · {{ $lowStock }} low stock · {{ $outOfStock }} out of stock</div>
    <a href="{{ route('products') }}" class="block mt-3 text-xs text-indigo-600 hover:underline">Manage products →</a>
</div>
