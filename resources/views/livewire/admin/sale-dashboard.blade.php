<div class="space-y-6">
    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Today's Sales</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($today, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Weekly Sales</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($week, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Monthly Sales</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($month, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Total Revenue</p>
            <p class="text-xl font-bold text-indigo-600 dark:text-indigo-400 mt-1">${{ number_format($totalRevenue, 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Total Orders</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $totalOrders }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Average Order Value</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($averageOrderValue, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Low Stock</p>
            <p class="text-xl font-bold text-yellow-600 mt-1">{{ $lowStock }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Out of Stock</p>
            <p class="text-xl font-bold text-red-600 mt-1">{{ $outOfStock }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Order Status Breakdown --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-4">Orders by Status</h3>
            <div class="space-y-2">
                @php $statusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded']; @endphp
                @foreach ($statusLabels as $key => $label)
                    @if (isset($statusCounts[$key]))
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">{{ $label }}</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $statusCounts[$key] }}</span>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Top Selling Products --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-4">Top Selling Products</h3>
            <div class="space-y-3">
                @forelse ($topProducts as $product)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ $product->name }}</span>
                        <span class="text-sm font-medium text-indigo-600">{{ (int) $product->sold }} sold</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No sales yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Customers --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-4">Customers</h3>
            <div class="space-y-2">
                <div class="flex justify-between text-sm"><span class="text-gray-600 dark:text-gray-400">New (this month)</span><span class="font-medium">{{ $newCustomers }}</span></div>
                <div class="flex justify-between text-sm"><span class="text-gray-600 dark:text-gray-400">Total Customers</span><span class="font-medium">{{ \App\Models\Customer::count() }}</span></div>
            </div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mt-5 mb-3">Recent Customers</h3>
            <div class="space-y-2">
                @forelse ($recentCustomers as $customer)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-700 dark:text-gray-300">{{ $customer->name }}</span>
                        <span class="text-xs text-gray-400">{{ $customer->created_at->format('M d') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No customers yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Orders --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Recent Orders</h3>
            <a href="{{ route('store.orders') }}" wire:navigate class="text-xs text-indigo-600 hover:text-indigo-800">View All</a>
        </div>
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-2">Order</th>
                    <th class="px-4 py-2">Customer</th>
                    <th class="px-4 py-2">Total</th>
                    <th class="px-4 py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($recentOrders as $order)
                    <tr>
                        <td class="px-4 py-3 text-sm font-medium text-indigo-600">{{ $order->order_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $order->customer?->name }}</td>
                        <td class="px-4 py-3 text-sm font-medium">${{ number_format($order->total, 2) }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">{{ ucfirst($order->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">No orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
