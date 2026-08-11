<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Shop</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Browse and add products to your cart.</p>
        </div>
        <button type="button" wire:click="$set('showCart', true)" class="relative px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
            Cart
            @if ($cartCount)
                <span class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">{{ $cartCount }}</span>
            @endif
        </button>
    </div>

    {{-- Category strip --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-4">Shop by Category</h2>
        <div class="flex gap-4 overflow-x-auto pb-2">
            <button type="button" wire:click="selectCategory(null)"
                    class="flex flex-col items-center gap-2 min-w-[120px] p-3 rounded-xl border transition-colors {{ $categoryId === null ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300' }}">
                <div class="w-14 h-14 rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 dark:from-indigo-900/30 dark:to-purple-900/30 flex items-center justify-center">
                    <svg class="w-7 h-7 text-indigo-500 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">All</span>
                <span class="text-[10px] text-gray-400">{{ $products->total() }} products</span>
            </button>
            @foreach ($categories as $cat)
                <button type="button" wire:click="selectCategory({{ $cat->id }})"
                        class="flex flex-col items-center gap-2 min-w-[120px] p-3 rounded-xl border transition-colors {{ $categoryId === $cat->id ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300' }}">
                    <div class="w-14 h-14 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center overflow-hidden">
                        @if ($cat->image)
                            <img src="{{ Storage::url($cat->image) }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                        @else
                            <svg class="w-7 h-7 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        @endif
                    </div>
                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $cat->name }}</span>
                    <span class="text-[10px] text-gray-400">{{ $cat->products_count }} products</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_280px] gap-6 items-start">
        {{-- Product grid --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">
                    Products
                    <span class="text-gray-400 font-normal">({{ $products->total() }})</span>
                </h2>
                <div class="flex items-center gap-2">
                    @if ($search || $categoryId || ($minPrice !== $priceFloor) || ($maxPrice !== $priceCeil))
                        <button type="button" wire:click="clearFilters" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Clear filters</button>
                    @endif
                    <select wire:model.live="sort" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        @foreach (\App\Livewire\Shop::SORTS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @forelse ($products as $product)
                @php
                    $meta = $product->meta;
                    $price = $meta?->sale_price ?? $meta?->regular_price ?? 0;
                    $sale = $meta?->sale_price && $meta?->regular_price && $meta->regular_price > $meta->sale_price;
                @endphp
            @empty
                <div class="text-center py-16">
                    <p class="text-gray-500 dark:text-gray-400">No products match your filters.</p>
                </div>
            @endforelse

            @if ($products->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($products as $product)
                        @php
                            $meta = $product->meta;
                            $price = $meta?->sale_price ?? $meta?->regular_price ?? 0;
                            $sale = $meta?->sale_price && $meta?->regular_price && $meta->regular_price > $meta->sale_price;
                        @endphp
                        <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col bg-white dark:bg-gray-800">
                            <a href="{{ route('shop.product', $product->slug) }}" wire:navigate class="block h-44 bg-gray-100 dark:bg-gray-700 overflow-hidden group">
                                @if ($product->main_image)
                                    <img src="{{ Storage::url($product->main_image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                @endif
                            </a>
                            <div class="p-4 flex flex-col flex-1">
                                <a href="{{ route('shop.product', $product->slug) }}" wire:navigate>
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 line-clamp-2 hover:text-indigo-600 dark:hover:text-indigo-400">{{ $product->name }}</h3>
                                </a>
                                <div class="mt-2 mb-3 flex items-baseline gap-2">
                                    <span class="text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $price, 2) }}</span>
                                    @if ($sale)
                                        <span class="text-xs text-gray-400 line-through">${{ number_format((float) $meta->regular_price, 2) }}</span>
                                    @endif
                                </div>
                                <button type="button" wire:click="addToCart({{ $product->id }})"
                                        class="mt-auto w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-4">{{ $products->links(data: ['scrollTo' => false]) }}</div>
        </div>

        {{-- Right sidebar --}}
        <aside class="lg:sticky lg:top-24 space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Notifications</h2>
                <livewire:push-subscribe />
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Search</h2>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search products..."
                           class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Price Range</h2>
                <div class="mb-2 text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between">
                    <span>${{ number_format($minPrice, 0) }}</span>
                    <span>—</span>
                    <span>${{ number_format($maxPrice, 0) }}</span>
                </div>
                <input type="range" wire:model.live="minPrice" min="{{ $priceFloor }}" max="{{ $priceCeil }}" step="1"
                       class="w-full accent-indigo-600">
                <input type="range" wire:model.live="maxPrice" min="{{ $priceFloor }}" max="{{ $priceCeil }}" step="1"
                       class="w-full mt-2 accent-indigo-600">
                <div class="flex gap-2 mt-4">
                    <div class="flex-1">
                        <label class="block text-[10px] text-gray-400 mb-1">Min</label>
                        <input type="number" wire:model="minPrice" min="{{ $priceFloor }}" max="{{ $priceCeil }}"
                               class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] text-gray-400 mb-1">Max</label>
                        <input type="number" wire:model="maxPrice" min="{{ $priceFloor }}" max="{{ $priceCeil }}"
                               class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                </div>
                <button type="button" wire:click="applyPriceRange"
                        class="mt-4 w-full px-4 py-2 bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-sm font-medium rounded-lg hover:bg-gray-700 dark:hover:bg-gray-200 transition-colors">
                    Apply Price
                </button>
            </div>
        </aside>
    </div>

    {{-- Cart drawer --}}
    @if ($showCart)
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="$set('showCart', false)"></div>
        <div class="fixed inset-y-0 right-0 z-[410] w-full max-w-sm bg-white dark:bg-gray-900 shadow-2xl border-l border-gray-200 dark:border-gray-800 flex flex-col">
            <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Your Cart ({{ $cartCount }})</h3>
                <button type="button" wire:click="$set('showCart', false)" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                @forelse ($cartItems as $item)
                    <div class="flex gap-3">
                        <div class="w-16 h-16 rounded-lg bg-gray-100 dark:bg-gray-800 overflow-hidden flex-shrink-0">
                            @if ($item['image'])
                                <img src="{{ Storage::url($item['image']) }}" alt="" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 line-clamp-1">{{ $item['name'] }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">${{ number_format($item['unitPrice'], 2) }}</p>
                            <div class="flex items-center gap-2 mt-1.5">
                                <button type="button" wire:click="updateQty('{{ $item['key'] }}', {{ $item['qty'] - 1 }})" class="w-6 h-6 border border-gray-300 dark:border-gray-600 rounded text-gray-500 text-xs">−</button>
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $item['qty'] }}</span>
                                <button type="button" wire:click="updateQty('{{ $item['key'] }}', {{ $item['qty'] + 1 }})" class="w-6 h-6 border border-gray-300 dark:border-gray-600 rounded text-gray-500 text-xs">+</button>
                                <button type="button" wire:click="removeFromCart('{{ $item['key'] }}')" class="ml-auto text-xs text-red-500 hover:text-red-700">Remove</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-10">Your cart is empty.</p>
                @endforelse
            </div>
            @if ($cartCount)
                <div class="p-5 border-t border-gray-200 dark:border-gray-800">
                    <div class="flex justify-between text-sm mb-3">
                        <span class="text-gray-500">Total</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100">${{ number_format($cartTotal, 2) }}</span>
                    </div>
                    <a href="{{ route('checkout') }}" class="block w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors text-center">Checkout</a>
                </div>
            @endif
        </div>
    @endif
</div>
