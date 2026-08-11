<div>
    <div class="mb-4">
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by name or SKU..."
                class="w-full sm:w-72 pl-10 pr-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white dark:bg-gray-800 dark:text-gray-200 dark:placeholder-gray-400"
            >
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th wire:click="sortBy('name')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                        <div class="flex items-center gap-1.5">
                            <span>Product</span>
                            <svg class="w-3 h-3 {{ $sortField === 'name' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                @if ($sortField === 'name' && $sortDirection === 'asc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                @elseif ($sortField === 'name' && $sortDirection === 'desc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                @endif
                            </svg>
                        </div>
                    </th>
                    <th class="px-6 py-3">SKU</th>
                    <th wire:click="sortBy('type')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                        <div class="flex items-center gap-1.5">
                            <span>Type</span>
                            <svg class="w-3 h-3 {{ $sortField === 'type' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                @if ($sortField === 'type' && $sortDirection === 'asc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                @elseif ($sortField === 'type' && $sortDirection === 'desc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                @endif
                            </svg>
                        </div>
                    </th>
                    <th class="px-6 py-3">Price</th>
                    <th class="px-6 py-3">Stock</th>
                    <th wire:click="sortBy('status')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                        <div class="flex items-center gap-1.5">
                            <span>Status</span>
                            <svg class="w-3 h-3 {{ $sortField === 'status' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                @if ($sortField === 'status' && $sortDirection === 'asc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                @elseif ($sortField === 'status' && $sortDirection === 'desc')
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                @endif
                            </svg>
                        </div>
                    </th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($products as $product)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if ($product->main_image)
                                    <img src="{{ Storage::url($product->main_image) }}" class="w-10 h-10 rounded object-cover">
                                @else
                                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded flex items-center justify-center text-gray-400 text-xs">N/A</div>
                                @endif
                                <div>
                                    <a href="{{ route('products.edit', $product->id) }}" wire:navigate class="text-sm font-medium text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400">{{ $product->name }}</a>
                                    @if ($product->brand)
                                        <p class="text-xs text-gray-400">{{ $product->brand->name }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">{{ $product->sku ?? '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400 capitalize">{{ $product->type }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">
                            @if ($product->meta && $product->meta->regular_price)
                                ${{ number_format($product->meta->regular_price, 2) }}
                                @if ($product->meta->sale_price)
                                    <span class="text-red-500 line-through ml-1">${{ number_format($product->meta->sale_price, 2) }}</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @if ($product->meta)
                                <span class="{{ $product->meta->stock_status === 'instock' ? 'text-green-600 dark:text-green-400' : ($product->meta->stock_status === 'outofstock' ? 'text-red-600 dark:text-red-400' : 'text-yellow-600 dark:text-yellow-400') }}">
                                    {{ ucfirst($product->meta->stock_status) }}
                                </span>
                                @if ($product->meta->manage_stock && $product->meta->stock_quantity !== null)
                                    <span class="text-gray-400 dark:text-gray-500">({{ $product->meta->stock_quantity }})</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $product->status === 'published' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300' }}">
                                {{ ucfirst($product->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <a href="{{ route('products.edit', $product->id) }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">No products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800">
        {{ $products->links(data: ['scrollTo' => false]) }}
    </div>
</div>
