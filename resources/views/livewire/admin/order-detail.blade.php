<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <a href="{{ route('store.orders') }}" class="text-sm text-indigo-600 hover:underline">← All orders</a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Order {{ $order->order_number }}</h1>
            <p class="text-sm text-gray-500">
                {{ $order->customer?->name }} · {{ $order->customer?->email }} · {{ $order->customer?->phone }}
                · placed {{ $order->created_at->format('M d, Y H:i') }} via {{ $order->placed_via }}
            </p>
            @if ($order->is_flagged)
                <span class="inline-block mt-1 px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 text-xs rounded">Fraud flag: {{ implode(', ', $order->fraud_flags ?? []) }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2 text-sm">
            <span class="px-3 py-1 rounded-lg {{ $order->payment_status === 'paid' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400' }} capitalize">{{ str_replace('_', ' ', $order->payment_status) }}</span>
            <span class="px-3 py-1 rounded-lg {{ $order->status === 'completed' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400' }} capitalize">{{ str_replace('_', ' ', $order->status) }}</span>
            <a href="{{ route('order.invoice', ['order' => $order->order_number]) }}" target="_blank" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">Invoice</a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1 mb-4 border-b border-gray-200 dark:border-gray-700">
        @foreach (['summary' => 'Summary', 'fulfillment' => 'Fulfillment', 'payment' => 'Payment', 'notes' => 'Notes & Timeline'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')" class="px-4 py-2 text-sm font-medium border-b-2 {{ $activeTab === $key ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700' }}">{{ $label }}</button>
        @endforeach
    </div>

    {{-- Summary --}}
    @if ($activeTab === 'summary')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Ordered products</div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                                <th class="px-4 py-2">Product</th>
                                <th class="px-4 py-2">Qty</th>
                                <th class="px-4 py-2 text-right">Price</th>
                                <th class="px-4 py-2 text-right">Total</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($order->items as $item)
                                <tr class="text-gray-700 dark:text-gray-300">
                                    <td class="px-4 py-2">
                                        <div>{{ $item->name }}</div>
                                        <div class="text-xs text-gray-400">SKU: {{ $item->sku ?: '—' }}</div>
                                    </td>
                                    <td class="px-4 py-2">
                                        <input type="number" wire:model="itemQty.{{ $item->id }}" min="0" class="w-20 px-2 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <button type="button" wire:click="changeItemQty({{ $item->id }})" class="ml-1 text-xs text-indigo-600 hover:underline">Update</button>
                                    </td>
                                    <td class="px-4 py-2 text-right">${{ number_format($item->price, 2) }}</td>
                                    <td class="px-4 py-2 text-right">${{ number_format($item->total, 2) }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <button type="button" wire:click="removeItem({{ $item->id }})" wire:confirm="Remove this item?" class="text-xs text-red-500 hover:underline">Remove</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 text-sm space-y-1">
                        <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Subtotal</span><span>${{ number_format($order->subtotal, 2) }}</span></div>
                        @if ($order->discount > 0)
                            <div class="flex justify-between text-green-600"><span>Discount{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}</span><span>−${{ number_format($order->discount, 2) }}</span></div>
                        @endif
                        <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Shipping</span><span>{{ $order->shipping_fee > 0 ? '$' . number_format($order->shipping_fee, 2) : 'Free' }}</span></div>
                        @if ($order->shipping_zone)
                            <div class="flex justify-between text-gray-500"><span>Shipping zone</span><span>{{ $order->shipping_zone }}</span></div>
                        @endif
                        <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Tax</span><span>${{ number_format($order->tax, 2) }}</span></div>
                        <div class="flex justify-between font-semibold text-gray-900 dark:text-gray-100"><span>Total</span><span>${{ number_format($order->total, 2) }}</span></div>
                        <div class="flex justify-between text-gray-500"><span>Paid</span><span>${{ number_format($paidAmount, 2) }}</span></div>
                        <div class="flex justify-between text-gray-500"><span>Refunded</span><span>${{ number_format($refundedAmount, 2) }}</span></div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Add product</div>
                    <div class="flex gap-2">
                        <input type="text" wire:model.live.debounce.300ms="productSearch" placeholder="Search product..." class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <input type="number" wire:model="addProductQty" min="1" class="w-20 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <button type="button" wire:click="addItem" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Add</button>
                    </div>
                    @if ($products->isNotEmpty())
                        <div class="mt-2 border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-100 dark:divide-gray-800 max-h-48 overflow-auto">
                            @foreach ($products as $p)
                                <button type="button" wire:click="$set('addProductId', {{ $p->id }})" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-800 {{ $addProductId === $p->id ? 'bg-indigo-50 dark:bg-indigo-900/20' : '' }}">
                                    {{ $p->name }} <span class="text-xs text-gray-400">({{ $p->sku }})</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @error('addProductId') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Status</div>
                    <div class="flex flex-wrap gap-2">
                        <select wire:model="status" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach ($statuses as $s)
                                <option value="{{ $s->slug }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="updateStatus" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Update</button>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Billing address</div>
                    <p class="text-gray-600 dark:text-gray-400">
                        {{ $order->billing_address['first_name'] ?? '' }} {{ $order->billing_address['last_name'] ?? '' }}<br>
                        {{ $order->billing_address['address_line_1'] ?? '' }} {{ $order->billing_address['address_line_2'] ?? '' }}<br>
                        {{ $order->billing_address['city'] ?? '' }} {{ $order->billing_address['state'] ?? '' }} {{ $order->billing_address['postal_code'] ?? '' }}<br>
                        {{ $order->billing_address['country'] ?? '' }}
                    </p>
                </div>
                @if ($order->shipping_address)
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm">
                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Shipping address</div>
                        <p class="text-gray-600 dark:text-gray-400">
                            {{ $order->shipping_address['receiver_name'] ?? '' }}<br>
                            {{ $order->shipping_address['address'] ?? '' }}<br>
                            {{ $order->shipping_address['city'] ?? '' }} {{ $order->shipping_address['postal_code'] ?? '' }}<br>
                            {{ $order->shipping_address['country'] ?? '' }}
                        </p>
                    </div>
                @endif
                @if ($order->customer_notes)
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 text-sm">
                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-1">Customer notes</div>
                        <p class="text-gray-600 dark:text-gray-400">{{ $order->customer_notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Fulfillment --}}
    @if ($activeTab === 'fulfillment')
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 max-w-2xl space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Shipment &amp; fulfillment</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Shipping status</label>
                    <input type="text" wire:model="shippingStatus" placeholder="preparing, packed, out_for_delivery..." class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Shipment number</label>
                    <input type="text" wire:model="shipmentNumber" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tracking number</label>
                    <input type="text" wire:model="trackingNumber" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Carrier</label>
                    <input type="text" wire:model="trackingCarrier" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tracking URL</label>
                    <input type="url" wire:model="trackingUrl" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Warehouse</label>
                    <input type="text" wire:model="warehouse" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Driver / Courier</label>
                    <input type="text" wire:model="driverName" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Driver phone</label>
                    <input type="text" wire:model="driverPhone" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Vehicle number</label>
                    <input type="text" wire:model="vehicleNumber" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Shipment date</label>
                    <input type="date" wire:model="shipmentDate" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Estimated delivery</label>
                    <input type="date" wire:model="estimatedDelivery" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Package weight (kg)</label>
                    <input type="number" step="0.01" wire:model="packageWeight" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Dimensions</label>
                    <input type="text" wire:model="packageDimensions" placeholder="30×20×10 cm" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delivery cost</label>
                    <input type="number" step="0.01" wire:model="deliveryCost" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Picker</label>
                    <input type="text" wire:model="picker" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Packing employee</label>
                    <input type="text" wire:model="packingEmployee" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Quality checker</label>
                    <input type="text" wire:model="qualityChecker" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Shipping notes</label>
                    <textarea wire:model="shippingNotes" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                </div>
            </div>
            <button type="button" wire:click="saveShipment" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save shipment</button>
        </div>
    @endif

    {{-- Payment --}}
    @if ($activeTab === 'payment')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Payment</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Method: <strong>{{ $order->payment_method }}</strong> · Status: <strong class="capitalize">{{ str_replace('_', ' ', $order->payment_status) }}</strong><br>
                    Total: ${{ number_format($order->total, 2) }} · Paid: ${{ number_format($paidAmount, 2) }} · Refunded: ${{ number_format($refundedAmount, 2) }}
                </p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="verifyPayment" class="px-3 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700">Verify / Confirm payment</button>
                    <button type="button" wire:click="markPaid" class="px-3 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Mark paid</button>
                    <button type="button" wire:click="markUnpaid" class="px-3 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">Mark unpaid</button>
                </div>

                <div class="border-t border-gray-100 dark:border-gray-800 pt-4">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Refund</h3>
                    <div class="space-y-3">
                        <div class="flex gap-2">
                            <input type="number" step="0.01" wire:model="refundAmount" class="w-32 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <select wire:model="refundMethod" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="manual">Manual</option>
                                <option value="gateway">Gateway</option>
                                <option value="store_credit">Store credit</option>
                            </select>
                        </div>
                        <input type="text" wire:model="refundReason" placeholder="Reason (optional)" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <button type="button" wire:click="refund" wire:confirm="Process this refund?" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700">Refund</button>
                    </div>
                </div>

                @if ($order->payments->isNotEmpty())
                    <div class="border-t border-gray-100 dark:border-gray-800 pt-4">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Payment records</h3>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold text-gray-500 uppercase">
                                    <th class="py-1">Gateway</th><th class="py-1">Tx</th><th class="py-1 text-right">Amount</th><th class="py-1">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($order->payments as $p)
                                    <tr>
                                        <td class="py-1">{{ $p->gateway }}</td>
                                        <td class="py-1 text-xs">{{ $p->transaction_id ?: '—' }}</td>
                                        <td class="py-1 text-right">${{ number_format($p->amount, 2) }}</td>
                                        <td class="py-1 capitalize">{{ $p->status }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Refund history</h3>
                @if ($order->refunds->isEmpty())
                    <p class="text-sm text-gray-500">No refunds.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($order->refunds as $r)
                            <div class="text-sm border border-gray-100 dark:border-gray-800 rounded-lg p-3">
                                <div class="flex justify-between">
                                    <span class="font-medium">${{ number_format($r->amount, 2) }} · {{ $r->method }}</span>
                                    <span class="text-xs text-gray-500">{{ $r->created_at->format('M d, Y') }}</span>
                                </div>
                                <div class="text-xs text-gray-500">{{ $r->reason }} · {{ $r->status }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Notes & Timeline --}}
    @if ($activeTab === 'notes')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Admin notes</div>
                    <textarea wire:model="adminNotes" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    <button type="button" wire:click="saveAdminNotes" class="mt-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save</button>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Add internal note</div>
                    <textarea wire:model="noteBody" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    <button type="button" wire:click="addNote" class="mt-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Add note</button>
                </div>
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Internal notes</div>
                    @if ($order->notes->isEmpty())
                        <p class="text-sm text-gray-500">No internal notes.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($order->notes as $n)
                                <div class="text-sm border border-gray-100 dark:border-gray-800 rounded-lg p-3">
                                    <p class="text-gray-700 dark:text-gray-300">{{ $n->body }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $n->user?->name }} · {{ $n->created_at->format('M d, Y H:i') }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
                <div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Order timeline</div>
                @if ($order->timeline->isEmpty())
                    <p class="text-sm text-gray-500">No events yet.</p>
                @else
                    <ol class="space-y-3 text-sm">
                        @foreach ($order->timeline->reverse() as $entry)
                            <li class="flex gap-3">
                                <span class="w-2 h-2 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                                <div>
                                    <div class="text-gray-900 dark:text-gray-100">{{ $entry->description ?? $entry->event }}</div>
                                    <div class="text-xs text-gray-500">{{ $entry->created_at->format('M d, Y H:i') }} · {{ $entry->actor_type }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    @endif
</div>
