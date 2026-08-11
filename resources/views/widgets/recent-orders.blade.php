@php
    $orders = \App\Models\Order::with('customer')->latest()->take(8)->get();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Recent Orders</h3>
        <a href="{{ route('store.orders') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
    </div>
    @forelse ($orders as $o)
        <div class="flex items-center justify-between py-2 text-sm border-b border-gray-100 dark:border-gray-800 last:border-0">
            <div class="min-w-0">
                <div class="font-medium text-gray-800 dark:text-white/90">{{ $o->order_number }}</div>
                <div class="text-xs text-gray-500">{{ $o->customer?->name ?? 'Guest' }} · {{ $o->created_at->format('M d') }}</div>
            </div>
            <div class="text-right">
                <div class="font-medium text-gray-800 dark:text-white/90">${{ number_format($o->total, 2) }}</div>
                <div class="text-xs capitalize {{ $o->status === 'completed' || $o->status === 'delivered' ? 'text-green-600' : ($o->status === 'cancelled' ? 'text-red-600' : 'text-gray-500') }}">{{ str_replace('_', ' ', $o->status) }}</div>
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-500">No orders yet.</p>
    @endforelse
</div>
