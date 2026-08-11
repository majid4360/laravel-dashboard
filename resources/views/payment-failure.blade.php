<x-app-layout>
    @php
        $order = \App\Models\Order::with('payments')->where('order_number', request()->route('order'))->first();
        $payment = $order?->payments()->latest()->first();
    @endphp
    <div class="max-w-xl mx-auto py-16 px-4 text-center space-y-6">
        <div class="w-16 h-16 mx-auto rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 flex items-center justify-center text-3xl">✕</div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">پرداخت ناموفق</h1>
        @if ($order)
            <p class="text-gray-600 dark:text-gray-400">پرداخت سفارش #{{ $order->order_number }} انجام نشد.</p>
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 text-sm space-y-2">
                <div class="flex justify-between"><span class="text-gray-500">مبلغ</span><span class="font-medium">${{ number_format($order->total, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Gateway</span><span class="font-medium">{{ strtoupper($payment?->gateway ?? '—') }}</span></div>
                @if ($payment?->error_code)
                    <div class="flex justify-between text-red-600"><span>Error</span><span>{{ $payment->error_code }}</span></div>
                @endif
                <div class="flex justify-between"><span class="text-gray-500">Status</span><span class="font-medium capitalize">{{ str_replace('_', ' ', $payment?->status ?? 'unknown') }}</span></div>
            </div>
            <div class="flex justify-center gap-3">
                <a href="{{ route('checkout.thank-you', ['order' => $order->order_number]) }}" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">تلاش مجدد برای پرداخت</a>
                <a href="{{ route('shop') }}" class="px-5 py-2.5 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">بازگشت به فروشگاه</a>
            </div>
        @else
            <p class="text-gray-500">Order not found.</p>
            <a href="{{ route('shop') }}" class="text-indigo-600 hover:underline">بازگشت به فروشگاه</a>
        @endif
    </div>
</x-app-layout>
