<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Your orders</h1>

    @if ($showLookup)
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 max-w-md space-y-4">
            <p class="text-sm text-gray-600 dark:text-gray-400">Find an order by email and order number (useful for guest orders).</p>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                <input type="email" wire:model="lookupEmail" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                @error('lookupEmail') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Order number</label>
                <input type="text" wire:model="lookupNumber" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                @error('lookupNumber') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
            </div>
            @if ($lookupError)
                <p class="text-xs text-red-500">{{ $lookupError }}</p>
            @endif
            <button type="button" wire:click="lookup" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Find order</button>
        </div>
    @endif

    @if ($orders->isEmpty())
        <p class="text-gray-500 dark:text-gray-400 text-sm">No orders found yet.</p>
    @else
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($orders as $order)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-3 font-medium">{{ $order->order_number }}</td>
                            <td class="px-4 py-3">{{ $order->created_at->format('M d, Y') }}</td>
                            <td class="px-4 py-3">${{ number_format($order->total, 2) }}</td>
                            <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $order->payment_status) }}</td>
                            <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $order->status) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('account.order', ['order' => $order->order_number]) }}" class="text-indigo-600 hover:underline text-sm">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $orders->links() }}</div>
    @endif

    <a href="{{ route('shop') }}" class="inline-block text-sm text-indigo-600 hover:underline">← Continue shopping</a>
</div>
