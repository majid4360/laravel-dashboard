<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div class="mb-4">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or SKU..." class="w-full sm:w-72 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                            <th class="px-4 py-3">Product</th>
                            <th class="px-4 py-3">Stock</th>
                            <th class="px-4 py-3">Reserved</th>
                            <th class="px-4 py-3">Available</th>
                            <th class="px-4 py-3">Sold</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($products as $product)
                            @php $avail = (float) $product->stock_qty - (float) $product->reserved_stock; @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $product->name }}</p>
                                    <p class="text-xs text-gray-400">{{ $product->sku ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm {{ $product->stock_qty <= $product->low_stock_threshold ? 'text-red-600 font-semibold' : 'text-gray-700 dark:text-gray-300' }}">{{ number_format($product->stock_qty) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ number_format($product->reserved_stock) }}</td>
                                <td class="px-4 py-3 text-sm font-semibold {{ $avail <= 0 ? 'text-red-600' : 'text-green-600' }}">{{ number_format($avail) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $product->sold_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button wire:click="openAdjust({{ $product->id }})" class="text-indigo-600 hover:text-indigo-900 text-sm">Adjust</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No products found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $products->links(data: ['scrollTo' => false]) }}</div>
        </div>

        <div>
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Recent Inventory Logs</h3>
                <div class="space-y-2 max-h-[500px] overflow-y-auto">
                    @forelse ($recentLogs as $log)
                        <div class="border border-gray-100 dark:border-gray-800 rounded-lg p-2.5">
                            <p class="text-xs font-medium text-gray-800 dark:text-gray-200">{{ $log->product?->name }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span class="font-semibold {{ $log->change >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $log->change >= 0 ? '+' : '' }}{{ number_format($log->change) }}</span>
                                ({{ number_format($log->quantity_before) }} → {{ number_format($log->quantity_after) }})
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5 capitalize">{{ str_replace('_', ' ', $log->reason) }} · {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 text-center py-4">No inventory logs yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Adjust Modal --}}
    @if ($adjustProductId)
        @php $adjustProduct = \App\Models\Product::find($adjustProductId); @endphp
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-sm p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-1">Adjust Stock</h3>
                <p class="text-sm text-gray-500 mb-4">{{ $adjustProduct?->name }} (current: {{ number_format($adjustProduct?->stock_qty ?? 0) }})</p>
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Change (use + / -)</label>
                        <input type="number" step="0.01" wire:model="adjustQty" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Reason</label>
                        <select wire:model="adjustReason" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="manual_adjustment">Manual Adjustment</option>
                            <option value="purchased">Purchased</option>
                            <option value="refund">Refund</option>
                            <option value="import">Import</option>
                            <option value="return">Return</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Notes</label>
                        <textarea wire:model="adjustNotes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 mt-4">
                    <button wire:click="adjustStock" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                    <button wire:click="closeAdjust" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
