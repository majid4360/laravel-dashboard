@php
    $products = \App\Models\Product::with('meta')->get()->filter(fn ($p) => $p->availableQuantity() !== null && $p->availableQuantity() <= (float) ($p->meta?->low_stock_amount ?? $p->low_stock_threshold ?? 10))->sortBy('stock_qty')->take(8);
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Low Stock Alert</h3>
        <a href="{{ route('store.inventory') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
    </div>
    @forelse ($products as $p)
        @php $stock = $p->availableQuantity(); @endphp
        <div class="flex items-center justify-between py-1.5 text-sm border-b border-gray-100 dark:border-gray-800 last:border-0">
            <span class="truncate text-gray-700 dark:text-gray-300">{{ $p->name }}</span>
            <span class="text-xs font-medium px-2 py-0.5 rounded {{ $stock <= 0 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300' }}">
                {{ $stock <= 0 ? 'Out' : $stock . ' left' }}
            </span>
        </div>
    @empty
        <p class="text-sm text-gray-500">All products well-stocked.</p>
    @endforelse
</div>
