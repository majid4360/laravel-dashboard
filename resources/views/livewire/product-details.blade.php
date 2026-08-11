<div class="space-y-8 pb-32 lg:pb-8">
    @if (session()->has('productMessage'))
        <div class="p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('productMessage') }}</div>
    @endif

    {{-- Breadcrumb --}}
    <nav class="text-sm text-gray-500 dark:text-gray-400 flex flex-wrap items-center gap-1.5">
        @foreach ($breadcrumbs as $bc)
            @if ($bc['url'])
                <a href="{{ $bc['url'] }}" class="hover:text-indigo-600 dark:hover:text-indigo-400" wire:navigate>{{ $bc['name'] }}</a>
                <span>/</span>
            @else
                <span class="text-gray-800 dark:text-gray-200 font-medium">{{ $bc['name'] }}</span>
            @endif
        @endforeach
    </nav>

    {{-- Main grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        {{-- LEFT: Gallery --}}
        <div>
            <div class="relative rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-hidden aspect-square">
                <div class="w-full h-full overflow-hidden" x-data x-on:mouseenter="$el.querySelector('img').style.transform = 'scale(1.5)'; $el.querySelector('img').style.transformOrigin = '50% 50%'" x-on:mousemove="$el.querySelector('img').style.transformOrigin = (($event.clientX - $el.getBoundingClientRect().left) / $el.getBoundingClientRect().width * 100) + '% ' + (($event.clientY - $el.getBoundingClientRect().top) / $el.getBoundingClientRect().height * 100) + '%'" x-on:mouseleave="$el.querySelector('img').style.transform = 'scale(1)'">
                    @if ($activeImage)
                        <img src="{{ $this->imageUrl($activeImage) }}" alt="{{ $product->name }}" class="w-full h-full object-cover transition-transform duration-200" loading="lazy">
                    @else
                        <div class="w-full h-full flex items-center justify-center bg-gray-50 dark:bg-gray-800">
                            <svg class="w-24 h-24 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    @endif
                </div>
                @if ($discountPercent)
                    <span class="absolute top-3 left-3 px-2 py-1 bg-red-600 text-white text-xs font-bold rounded-lg">-{{ $discountPercent }}%</span>
                @endif
            </div>

            {{-- Thumbnails --}}
            @if (count($gallery) > 1)
                <div class="flex gap-2 mt-3 overflow-x-auto pb-1">
                    @foreach ($gallery as $path)
                        <button type="button" wire:click="selectImage('{{ $path }}')"
                                class="w-20 h-20 rounded-lg overflow-hidden border-2 flex-shrink-0 {{ $activeImage === $path ? 'border-indigo-500' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300' }}">
                            <img src="{{ $this->imageUrl($path) }}" alt="" class="w-full h-full object-cover" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- RIGHT: Purchase panel --}}
        <div class="space-y-5">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $product->name }}</h1>
                @if ($brand)
                    <a href="#" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">{{ $brand->name }}</a>
                @endif
            </div>

            {{-- Rating --}}
            @php
                $avgRating = (float) $product->reviews()->where('status', 'approved')->avg('rating');
                $reviewsCount = $product->reviews()->where('status', 'approved')->count();
            @endphp
            @if ($reviewsCount)
            <div class="flex items-center gap-2 text-sm">
                <span class="flex text-amber-400">
                    @for ($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 {{ $avgRating >= $i ? 'fill-amber-400' : 'fill-gray-300 dark:fill-gray-600' }}" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.977 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    @endfor
                </span>
                <span class="text-gray-700 dark:text-gray-300 font-medium">{{ round($avgRating, 1) }}</span>
                <a href="#reviews" wire:click="switchTab('reviews')" class="text-gray-500 dark:text-gray-400 hover:text-indigo-600">{{ $reviewsCount }} reviews</a>
            </div>
            @endif

            {{-- Price --}}
            <div class="space-y-1">
                <div class="flex items-baseline gap-3">
                    @if ($salePrice)
                        <span class="text-3xl font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $salePrice, 2) }}</span>
                        <span class="text-lg text-gray-400 line-through">${{ number_format((float) $regularPrice, 2) }}</span>
                    @elseif ($regularPrice)
                        <span class="text-3xl font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $regularPrice, 2) }}</span>
                    @else
                        <span class="text-3xl font-bold text-gray-900 dark:text-gray-100">Price on request</span>
                    @endif
                </div>
                @if ($discountPercent && $savings)
                    <p class="text-sm text-red-600 dark:text-red-400">
                        Save ${{ number_format($savings, 2) }} <span class="font-semibold">({{ $discountPercent }}%)</span>
                    </p>
                @endif
            </div>

            {{-- Availability --}}
            <div class="flex items-center gap-2 text-sm">
                @if ($inStock)
                    <span class="px-2 py-0.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded-full text-xs font-medium">In Stock</span>
                    @if ($maxQty !== null && $maxQty <= 10)
                        <span class="text-amber-600 dark:text-amber-400">Only {{ $maxQty }} left in stock</span>
                    @endif
                @else
                    <span class="px-2 py-0.5 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 rounded-full text-xs font-medium">Out of Stock</span>
                @endif
            </div>

            {{-- Variations --}}
            @if (count($attributeGroups))
                <div class="space-y-4">
                    @foreach ($attributeGroups as $group)
                        <div>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ $group['attribute'] }}:
                                <span class="text-gray-500 font-normal">{{ $selectedAttributes[$group['attribute']] ?? 'Select' }}</span>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($group['terms'] as $term)
                                    @if ($term['color'] || $term['image'])
                                        <button type="button"
                                                wire:click="selectVariation('{{ $group['attribute'] }}', '{{ $term['name'] }}')"
                                                title="{{ $term['name'] }}"
                                                class="w-10 h-10 rounded-full border-2 overflow-hidden flex items-center justify-center {{ ($selectedAttributes[$group['attribute']] ?? null) === $term['name'] ? 'border-indigo-600 ring-2 ring-indigo-200' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-400' }}">
                                            @if ($term['image'])
                                                <img src="{{ $this->imageUrl($term['image']) }}" alt="{{ $term['name'] }}" class="w-full h-full object-cover">
                                            @else
                                                <span class="w-full h-full" style="background-color: {{ $term['color'] }}"></span>
                                            @endif
                                        </button>
                                    @else
                                        <button type="button"
                                                wire:click="selectVariation('{{ $group['attribute'] }}', '{{ $term['name'] }}')"
                                                class="px-4 py-2 text-sm rounded-lg border {{ ($selectedAttributes[$group['attribute']] ?? null) === $term['name'] ? 'border-indigo-600 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-indigo-400' }}">
                                            {{ $term['name'] }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- SKU + Qty + Actions --}}
            <div class="space-y-4">
                @if ($sku)
                    <p class="text-xs text-gray-500 dark:text-gray-400">SKU: <span class="font-medium">{{ $sku }}</span></p>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                        <button type="button" wire:click="decQty" class="w-10 h-11 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 text-lg">&minus;</button>
                        <input type="number" wire:model.live="qty" min="1" class="w-14 h-11 text-center border-x border-gray-300 dark:border-gray-600 bg-transparent text-sm font-medium dark:text-gray-200" value="{{ $qty }}">
                        <button type="button" wire:click="incQty" class="w-10 h-11 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 text-lg">+</button>
                    </div>

                    <button type="button" wire:click="addToCart" {{ $inStock ? '' : 'disabled' }}
                            class="flex-1 min-w-[160px] px-6 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        Add to Cart
                    </button>
                    <button type="button" wire:click="buyNow" {{ $inStock ? '' : 'disabled' }}
                            class="flex-1 min-w-[140px] px-6 py-3 bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-sm font-semibold rounded-lg hover:bg-gray-700 dark:hover:bg-gray-200 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        Buy Now
                    </button>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <button type="button" wire:click="toggleWishlist" class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-400 hover:text-red-500 transition-colors">
                        <svg class="w-5 h-5 {{ $isInWishlist ? 'fill-red-500 text-red-500' : 'fill-none' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                        </svg>
                        {{ $isInWishlist ? 'In Wishlist' : 'Add to Wishlist' }}
                    </button>
                    <button type="button" wire:click="toggleCompare" class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-400 hover:text-blue-500 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 12h16M4 16h16M8 4v16M16 4v16"/>
                        </svg>
                        {{ $isInCompare ? 'In Compare' : 'Compare' }}
                    </button>
                </div>

                {{-- Share --}}
                <div class="flex items-center gap-2 text-sm">
                    <span class="text-gray-500 dark:text-gray-400">Share:</span>
                    @php
                        $encoded = urlencode($shareUrl);
                    @endphp
                    <a target="_blank" href="https://www.facebook.com/sharer/sharer.php?u={{ $encoded }}" class="text-gray-500 hover:text-blue-600 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5 3.66 9.15 8.44 9.94v-7.03H7.9v-2.9h2.54V9.85c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.45 2.9h-2.33V22c4.78-.79 8.44-4.94 8.44-9.94z"/></svg>
                    </a>
                    <a target="_blank" href="https://twitter.com/intent/tweet?url={{ $encoded }}" class="text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                    </a>
                    <a target="_blank" href="https://wa.me/?text={{ $encoded }}" class="text-gray-500 hover:text-green-600 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    </a>
                    <a target="_blank" href="https://t.me/share/url?url={{ $encoded }}" class="text-gray-500 hover:text-blue-500 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 000 12a12 12 0 0012 12 12 12 0 0012-12A12 12 0 0012 0a12 12 0 00-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 01.171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                    </a>
                    <a target="_blank" href="https://pinterest.com/pin/create/button/?url={{ $encoded }}" class="text-gray-500 hover:text-red-600 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0C5.373 0 0 5.373 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12 0-6.627-5.373-12-12-12z"/></svg>
                    </a>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $shareUrl }}'); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy',1500)" class="inline-flex items-center gap-1 text-gray-500 hover:text-indigo-600 transition-colors text-xs">
                        Copy Link
                    </button>
                </div>
            </div>

            {{-- Short description --}}
            @if ($product->short_description)
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $product->short_description }}</p>
            @endif

            {{-- Product info --}}
            @if (count($productInfo))
                <div class="border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($productInfo as $label => $value)
                                <tr>
                                    <td class="px-4 py-2.5 bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-medium w-32">{{ $label }}</td>
                                    <td class="px-4 py-2.5 text-gray-800 dark:text-gray-200">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabs --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="flex overflow-x-auto border-b border-gray-200 dark:border-gray-800">
            @php $tabs = [['id' => 'description', 'label' => 'Description'], ['id' => 'specifications', 'label' => 'Specifications'], ['id' => 'reviews', 'label' => 'Reviews'], ['id' => 'qa', 'label' => 'Q & A'], ['id' => 'shipping', 'label' => 'Shipping']]; @endphp
            @foreach ($tabs as $tab)
                <button type="button" wire:click="switchTab('{{ $tab['id'] }}')"
                        class="px-5 py-3 text-sm font-medium whitespace-nowrap border-b-2 transition-colors {{ $activeTab === $tab['id'] ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' }}">
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        <div class="p-6">
            {{-- Description --}}
            @if ($activeTab === 'description')
                @if ($product->description)
                    <div class="prose prose-gray dark:prose-invert max-w-none text-sm leading-relaxed">{!! $product->description !!}</div>
                @else
                    <p class="text-sm text-gray-500">No description available.</p>
                @endif

                @foreach ($sections as $section)
                    @if ($section->type === 'package_contents')
                        @include('livewire.partials.product-content-section', ['section' => $section])
                    @endif
                @endforeach
            @endif

            {{-- Specifications --}}
            @if ($activeTab === 'specifications')
                @php
                    $specs = $sections->where('type', 'specifications')->first();
                @endphp
                @if ($specs && $specs->items->count())
                    <div class="border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                @foreach ($specs->items as $item)
                                    <tr>
                                        <td class="px-4 py-2.5 bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-medium w-1/3">{{ $item->key }}</td>
                                        <td class="px-4 py-2.5 text-gray-800 dark:text-gray-200">{{ $item->value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500">No specifications available.</p>
                @endif
            @endif

            {{-- Reviews --}}
            @if ($activeTab === 'reviews')
                <livewire:product-reviews :product-id="$product->id" wire:key="reviews-{{ $product->id }}" />
            @endif

            {{-- Q&A --}}
            @if ($activeTab === 'qa')
                @include('livewire.partials.product-qa')
            @endif

            {{-- Shipping --}}
            @if ($activeTab === 'shipping')
                @include('livewire.partials.product-shipping')
            @endif
        </div>
    </div>

    {{-- Content builder sections --}}
    @if ($sections->whereNotIn('type', ['specifications', 'package_contents'])->count())
        <div class="space-y-6">
            @foreach ($sections as $section)
                @if (in_array($section->type, ['specifications', 'package_contents']))
                    @continue
                @endif
                @include('livewire.partials.product-content-section', ['section' => $section])
            @endforeach
        </div>
    @endif

    {{-- Size guides --}}
    @if (count($sizeGuides))
        <div class="space-y-6">
            @foreach ($sizeGuides as $guide)
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">{{ $guide->name }}</h2>
                    @if ($guide->description)
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $guide->description }}</p>
                    @endif
                    @if ($guide->rows->count() && $guide->columns->count())
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm border-collapse">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2 border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 text-left font-medium text-gray-600 dark:text-gray-300">Size</th>
                                        @foreach ($guide->columns as $col)
                                            <th class="px-3 py-2 border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 text-left font-medium text-gray-600 dark:text-gray-300">{{ $col->label }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($guide->rows as $row)
                                        <tr>
                                            <td class="px-3 py-2 border border-gray-200 dark:border-gray-700 font-medium">{{ $row->label }}</td>
                                            @foreach ($guide->columns as $col)
                                                @php
                                                    $val = $row->values->firstWhere('column_id', $col->id);
                                                @endphp
                                                <td class="px-3 py-2 border border-gray-200 dark:border-gray-700">{{ $val?->value ?? '—' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- FAQ --}}
    @if ($faqs->count())
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Frequently Asked Questions</h2>
            <div class="space-y-3" x-data="{ open: null }">
                @foreach ($faqs as $i => $faq)
                    <div class="border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden">
                        <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex items-center justify-between px-4 py-3 text-sm font-medium text-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
                            {{ $faq['q'] }}
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open === {{ $i }} ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak class="px-4 pb-4 text-sm text-gray-600 dark:text-gray-400">{{ $faq['a'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Related --}}
    @if ($related->count())
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Related Products</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                @foreach ($related as $item)
                    @php
                        $m = $item->meta;
                        $p = $m?->sale_price ?? $m?->regular_price ?? 0;
                    @endphp
                    <a href="{{ route('shop.product', $item->slug) }}" wire:navigate class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-800 hover:shadow-md transition-shadow group">
                        <div class="h-40 bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            @if ($item->main_image)
                                <img src="{{ str_starts_with($item->main_image, 'http://') || str_starts_with($item->main_image, 'https://') ? $item->main_image : Storage::url($item->main_image) }}" alt="{{ $item->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 line-clamp-2">{{ $item->name }}</h3>
                            <p class="mt-1 text-sm font-bold text-gray-900 dark:text-gray-100">${{ number_format((float) $p, 2) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recently viewed --}}
    @if ($recentlyViewedProducts->count())
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Recently Viewed</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-6 gap-4">
                @foreach ($recentlyViewedProducts as $item)
                    @if ($item->id === $product->id) @continue @endif
                    @php $m = $item->meta; $p = $m?->sale_price ?? $m?->regular_price ?? 0; @endphp
                    <a href="{{ route('shop.product', $item->slug) }}" wire:navigate class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-800 hover:shadow-md transition-shadow">
                        <div class="h-24 bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            @if ($item->main_image)
                                <img src="{{ str_starts_with($item->main_image, 'http://') || str_starts_with($item->main_image, 'https://') ? $item->main_image : Storage::url($item->main_image) }}" alt="{{ $item->name }}" class="w-full h-full object-cover" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                            @endif
                        </div>
                        <div class="p-2.5">
                            <h3 class="text-xs font-medium text-gray-900 dark:text-gray-100 line-clamp-1">{{ $item->name }}</h3>
                            <p class="text-xs font-bold text-gray-900 dark:text-gray-100 mt-0.5">${{ number_format((float) $p, 2) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Sticky purchase bar --}}
    <div class="fixed bottom-0 inset-x-0 z-40 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 lg:hidden">
        <div class="flex items-center gap-3 px-4 py-3">
            @if ($activeImage)
                <img src="{{ $this->imageUrl($activeImage) }}" alt="" class="w-12 h-12 rounded-lg object-cover border border-gray-200 dark:border-gray-700">
            @endif
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 line-clamp-1">{{ $product->name }}</p>
                <p class="text-sm font-bold text-gray-900 dark:text-gray-100">
                    @if ($salePrice)
                        ${{ number_format((float) $salePrice, 2) }}
                        <span class="text-xs text-gray-400 line-through font-normal">${{ number_format((float) $regularPrice, 2) }}</span>
                    @else
                        ${{ number_format((float) ($regularPrice ?? 0), 2) }}
                    @endif
                </p>
            </div>
            <button type="button" wire:click="addToCart" {{ $inStock ? '' : 'disabled' }}
                    class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition-colors disabled:opacity-50">
                Add to Cart
            </button>
        </div>
    </div>

    {{-- SEO structured data --}}
    @php
        $seoReviewsCount = $product->reviews()->where('status', 'approved')->count();
        $seoAvgRating = $seoReviewsCount ? round((float) $product->reviews()->where('status', 'approved')->avg('rating'), 1) : 0;
    @endphp
    @push('scripts')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => $sku,
            'description' => $product->short_description ?? $product->description,
            'image' => $activeImage ? $this->imageUrl($activeImage) : null,
            'brand' => $brand ? ['@type' => 'Brand', 'name' => $brand->name] : null,
            'offers' => [
                '@type' => 'Offer',
                'price' => (float) ($salePrice ?? $regularPrice ?? 0),
                'priceCurrency' => 'USD',
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
            'aggregateRating' => $seoReviewsCount ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $seoAvgRating,
                'reviewCount' => $seoReviewsCount,
            ] : null,
        ], JSON_UNESCAPED_SLASHES) !!}
    </script>
    @endpush
</div>
