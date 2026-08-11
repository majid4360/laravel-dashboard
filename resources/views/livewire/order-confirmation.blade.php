<div class="text-center space-y-6">
    <div class="w-16 h-16 mx-auto rounded-full bg-green-100 dark:bg-green-900/30 text-green-600 flex items-center justify-center text-3xl">✓</div>
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Thank you for your order!</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">Order <strong>{{ $order->order_number }}</strong> has been received.</p>
    </div>

    @if ($order->is_flagged)
        <div class="p-3 bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 text-sm rounded-lg">
            Your order is under review and will be confirmed shortly.
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 text-left space-y-3 text-sm">
        <div class="flex justify-between"><span class="text-gray-500">Payment status</span><span class="font-medium capitalize">{{ str_replace('_', ' ', $order->payment_status) }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Order status</span><span class="font-medium capitalize">{{ $order->status }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Shipping method</span><span class="font-medium">{{ $order->shipping_method }}</span></div>
        @if ($order->shipping_zone)
            <div class="flex justify-between"><span class="text-gray-500">Shipping zone</span><span class="font-medium">{{ $order->shipping_zone }}</span></div>
        @endif
        @if ($order->estimated_delivery)
            <div class="flex justify-between"><span class="text-gray-500">Estimated delivery</span><span class="font-medium">{{ $order->estimated_delivery->format('M d, Y') }}</span></div>
        @endif
        <div class="flex justify-between"><span class="text-gray-500">Total</span><span class="font-semibold text-gray-900 dark:text-gray-100">${{ number_format($order->total, 2) }}</span></div>
    </div>

    <div class="flex flex-wrap justify-center gap-3">
        <a href="{{ route('order.invoice', ['order' => $order->order_number]) }}" target="_blank" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Download invoice</a>
        <a href="{{ route('account.order', ['order' => $order->order_number]) }}" class="px-5 py-2.5 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">Track order</a>
        <a href="{{ route('shop') }}" class="px-5 py-2.5 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">Continue shopping</a>
    </div>
</div>
