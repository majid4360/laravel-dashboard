<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('account.orders') }}" class="text-sm text-indigo-600 hover:underline">← All orders</a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">Order {{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500">Placed {{ $order->created_at->format('M d, Y \a\t H:i') }}</p>
        </div>
        <a href="{{ route('order.invoice', ['order' => $order->order_number]) }}" target="_blank" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Download invoice</a>
    </div>

    @if (session()->has('message'))
        <div class="p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Order status</div>
            <div class="font-semibold text-gray-900 dark:text-gray-100 capitalize">{{ str_replace('_', ' ', $order->status) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Payment</div>
            <div class="font-semibold text-gray-900 dark:text-gray-100 capitalize">{{ str_replace('_', ' ', $order->payment_status) }} · {{ $order->payment_method }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Shipping</div>
            <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $order->shipping_method }}</div>
            @if ($order->shipping_zone)
                <div class="text-xs text-gray-500">{{ $order->shipping_zone }}</div>
            @endif
        </div>
    </div>

    @if ($order->tracking_number)
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500 uppercase">Tracking</div>
                <div class="font-medium text-gray-900 dark:text-gray-100">{{ $order->tracking_carrier }} · {{ $order->tracking_number }}</div>
            </div>
            @if ($order->tracking_url)
                <a href="{{ $order->tracking_url }}" target="_blank" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Track shipment →</a>
            @endif
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Qty</th>
                    <th class="px-4 py-3 text-right">Price</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($order->items as $item)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3">{{ $item->name }}</td>
                        <td class="px-4 py-3">{{ $item->quantity }}</td>
                        <td class="px-4 py-3 text-right">${{ number_format($item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-100 dark:border-gray-800 text-sm space-y-1 text-right">
            <div>Subtotal: <strong>${{ number_format($order->subtotal, 2) }}</strong></div>
            @if ($order->discount > 0)
                <div class="text-green-600">Discount: −${{ number_format($order->discount, 2) }}</div>
            @endif
            <div>Shipping: <strong>{{ $order->shipping_fee > 0 ? '$' . number_format($order->shipping_fee, 2) : 'Free' }}</strong></div>
            @if ($order->tax > 0)
                <div>Tax: <strong>${{ number_format($order->tax, 2) }}</strong></div>
            @endif
            <div class="text-base">Total: <strong>${{ number_format($order->total, 2) }}</strong></div>
        </div>
    </div>

    @if ($order->shipping_address)
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm">
            <div class="text-xs text-gray-500 uppercase mb-1">Shipping address</div>
            <p>{{ $order->shipping_address['receiver_name'] ?? '' }}<br>{{ $order->shipping_address['address'] ?? '' }}<br>{{ $order->shipping_address['city'] ?? '' }} {{ $order->shipping_address['postal_code'] ?? '' }}, {{ $order->shipping_address['country'] ?? '' }}</p>
        </div>
    @endif

    @if ($order->timeline->isNotEmpty())
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase mb-3">Order history</div>
            <ol class="space-y-3 text-sm">
                @foreach ($order->timeline->reverse() as $entry)
                    <li class="flex gap-3">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                        <div>
                            <div class="text-gray-900 dark:text-gray-100">{{ $entry->description ?? $entry->event }}</div>
                            <div class="text-xs text-gray-500">{{ $entry->created_at->format('M d, Y H:i') }}</div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="flex gap-3">
        <button type="button" wire:click="reorder" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Reorder</button>
        @if ($this->canCancel())
            <button type="button" wire:click="cancel" wire:confirm="Cancel this order?" class="px-4 py-2 border border-red-300 dark:border-red-700 text-red-600 text-sm font-medium rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20">Cancel order</button>
        @endif
    </div>
</div>
