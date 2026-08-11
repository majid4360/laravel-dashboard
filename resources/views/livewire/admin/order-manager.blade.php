<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search order #, name, email, phone..." class="w-full sm:w-72 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
        <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->slug }}">{{ $status->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterPayment" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Payments</option>
            <option value="pending">Pending</option>
            <option value="paid">Paid</option>
            <option value="authorized">Authorized</option>
            <option value="failed">Failed</option>
            <option value="refunded">Refunded</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Payment</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($orders as $order)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-indigo-600 dark:text-indigo-400">{{ $order->order_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $order->customer?->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $order->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3">
                            @php $st = $statuses->firstWhere('slug', $order->status); @endphp
                            <span class="text-xs font-medium px-2 py-0.5 rounded-full text-white" style="background-color: {{ $st?->color ?? '#6b7280' }}">{{ $st?->name ?? ucfirst($order->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400 capitalize">{{ str_replace('_', ' ', $order->payment_status) }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-gray-100">${{ number_format($order->total, 2) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <button wire:click="viewOrder({{ $order->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 text-sm mr-3">Quick</button>
                            <a href="{{ route('store.orders.detail', ['order' => $order->id]) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 text-sm">Details</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links(data: ['scrollTo' => false]) }}</div>

    {{-- Order Detail Modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900 z-10">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $viewing->order_number }}</h3>
                        <p class="text-xs text-gray-500">{{ $viewing->created_at->format('M d, Y H:i') }}</p>
                    </div>
                    <button wire:click="closeOrder" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <div class="p-5 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Customer</h4>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $viewing->customer?->name }}</p>
                            <p class="text-xs text-gray-500">{{ $viewing->customer?->email }}</p>
                            <p class="text-xs text-gray-500">{{ $viewing->customer?->phone }}</p>
                        </div>
                        <div>
                            <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Shipping</h4>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $viewing->shipping_method ?? '—' }}</p>
                            @if ($viewing->shipping_address)
                                <p class="text-xs text-gray-500">{{ $viewing->shipping_address['address_line_1'] ?? '' }} {{ $viewing->shipping_address['city'] ?? '' }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Status</label>
                            <select wire:change="updateStatus({{ $viewing->id }}, $event.target.value)" class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded px-2 py-1.5 bg-white dark:bg-gray-800 dark:text-gray-200">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->slug }}" {{ $viewing->status === $status->slug ? 'selected' : '' }}>{{ $status->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Payment Status</label>
                            <select wire:change="updatePayment({{ $viewing->id }}, $event.target.value)" class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded px-2 py-1.5 bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="pending" {{ $viewing->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="authorized" {{ $viewing->payment_status === 'authorized' ? 'selected' : '' }}>Authorized</option>
                                <option value="paid" {{ $viewing->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="failed" {{ $viewing->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="refunded" {{ $viewing->payment_status === 'refunded' ? 'selected' : '' }}>Refunded</option>
                            </select>
                        </div>
                        <div><label class="block text-xs text-gray-500 mb-1">Payment Method</label><p class="text-sm">{{ $viewing->payment_method ?? '—' }}</p></div>
                        <div><label class="block text-xs text-gray-500 mb-1">Tracking</label><p class="text-sm text-gray-700 dark:text-gray-300">{{ $viewing->tracking_number ?? '—' }}</p></div>
                    </div>

                    {{-- Items --}}
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Items</h4>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                    <th class="py-2">Product</th>
                                    <th class="py-2">Qty</th>
                                    <th class="py-2">Price</th>
                                    <th class="py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($viewing->items as $item)
                                    <tr>
                                        <td class="py-2 text-gray-800 dark:text-gray-200">{{ $item->name }}</td>
                                        <td class="py-2 text-gray-600">{{ $item->quantity }}</td>
                                        <td class="py-2 text-gray-600">${{ number_format($item->price, 2) }}</td>
                                        <td class="py-2 text-right font-medium">${{ number_format($item->total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Totals --}}
                    <div class="space-y-1 text-sm">
                        <div class="flex justify-between text-gray-500"><span>Subtotal</span><span>${{ number_format($viewing->subtotal, 2) }}</span></div>
                        <div class="flex justify-between text-gray-500"><span>Discount</span><span>- ${{ number_format($viewing->discount, 2) }}</span></div>
                        <div class="flex justify-between text-gray-500"><span>Tax</span><span>${{ number_format($viewing->tax, 2) }}</span></div>
                        <div class="flex justify-between text-gray-500"><span>Shipping</span><span>${{ number_format($viewing->shipping_fee, 2) }}</span></div>
                        <div class="flex justify-between font-bold text-gray-900 dark:text-gray-100 border-t border-gray-200 dark:border-gray-800 pt-2"><span>Total</span><span>${{ number_format($viewing->total, 2) }}</span></div>
                    </div>

                    {{-- Admin / Tracking --}}
                    <div class="space-y-3 border-t border-gray-200 dark:border-gray-800 pt-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Admin Notes</label>
                            <textarea wire:model="adminNote" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div><label class="block text-xs text-gray-500 mb-1">Tracking Number</label><input type="text" wire:model="trackingNumber" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                            <div><label class="block text-xs text-gray-500 mb-1">Carrier</label><input type="text" wire:model="trackingCarrier" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                            <div><label class="block text-xs text-gray-500 mb-1">Tracking URL</label><input type="text" wire:model="trackingUrl" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        </div>
                        <button wire:click="saveOrderDetails" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Details</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
