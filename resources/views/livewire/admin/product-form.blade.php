<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <form wire:submit="save">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $product ? 'Edit Product' : 'Add Product' }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $product ? 'Update product details.' : 'Create a new product.' }}</p>
            </div>
            <div class="flex items-center gap-3">
                <select wire:model="status" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors">Save</button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <div class="lg:col-span-3 space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="flex border-b border-gray-200 dark:border-gray-800 overflow-x-auto">
                        @php $tabs = ['general' => 'General', 'inventory' => 'Inventory', 'shipping' => 'Shipping', 'attributes' => 'Attributes', 'variations' => 'Variations', 'downloads' => 'Downloads', 'content' => 'Content Builder', 'seo' => 'SEO']; @endphp
                        @foreach ($tabs as $key => $label)
                            <button type="button" wire:click="$set('activeTab', '{{ $key }}')" class="px-4 py-3 text-sm font-medium whitespace-nowrap border-b-2 transition-colors {{ $activeTab === $key ? 'border-indigo-600 text-indigo-600 dark:border-indigo-400 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="p-6">
                        {{-- GENERAL TAB --}}
                        @if ($activeTab === 'general')
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Product Name *</label>
                                        <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500">
                                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug *</label>
                                        <input type="text" wire:model="slug" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500">
                                        @error('slug') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                

                                <div wire:ignore>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                                    <textarea
                                        id="tinymce-editor"
                                        class="w-full border border-gray-300 dark:border-gray-600 rounded-lg"
                                        rows="8"
                                    >{{ $description }}</textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Short Description</label>
                                    <textarea wire:model="short_description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500"></textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Product Type</label>
                                        <select wire:model="type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <option value="simple">Simple</option>
                                            <option value="variable">Variable</option>
                                            <option value="grouped">Grouped</option>
                                            <option value="external">External/Affiliate</option>
                                            <option value="downloadable">Downloadable</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Visibility</label>
                                        <select wire:model="visibility" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <option value="catalog">Catalog & Search</option>
                                            <option value="search">Search Only</option>
                                            <option value="hidden">Hidden</option>
                                        </select>
                                    </div>
                                    <div class="flex items-end pb-2">
                                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                            <input type="checkbox" wire:model="featured" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                            Featured Product
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Product Image</label>
                                    <div class="flex items-start gap-4">
                                        @if ($main_image)
                                            <div class="relative group">
                                                <img src="{{ Storage::url($main_image) }}" class="w-24 h-24 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                                <button type="button" wire:click="$set('main_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs hover:bg-red-600">&times;</button>
                                            </div>
                                        @endif
                                        <button type="button" wire:click="openImagePicker('main')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800">Choose from Library</button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Gallery Images</label>
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($gallery as $index => $img)
                                            <div class="relative group">
                                                <img src="{{ Storage::url($img) }}" class="w-20 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                                <button type="button" wire:click="removeGalleryImage({{ $index }})" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs hover:bg-red-600">&times;</button>
                                            </div>
                                        @endforeach
                                        <button type="button" wire:click="openImagePicker('gallery')" class="w-20 h-20 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg flex items-center justify-center text-gray-400 hover:border-indigo-400 hover:text-indigo-400 transition-colors">
                                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Brand</label>
                                        <button type="button" wire:click="toggleShowAddBrand" class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">+ Add Brand</button>
                                    </div>
                                    <div
                                        x-data="{ open: false, search: '' }"
                                        wire:key="brand-select-{{ $brand_id ?? 'none' }}"
                                        @click.away="open = false"
                                        class="relative"
                                    >
                                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 hover:border-gray-400 dark:hover:border-gray-500">
                                            <span>{{ $brand_id ? $brands->firstWhere('id', $brand_id)?->name : 'No brand' }}</span>
                                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                        </button>
                                        <div x-show="open" class="absolute z-10 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-lg shadow-lg" style="display: none;">
                                            <div class="p-1">
                                                <input type="text" x-model="search" placeholder="Search brand..." class="w-full px-2 py-1.5 text-sm border border-gray-200 dark:border-gray-600 rounded bg-gray-50 dark:bg-gray-700 dark:text-gray-200 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                                            </div>
                                            <ul class="max-h-48 overflow-y-auto">
                                                <li>
                                                    <button type="button" @click="open = false; $wire.set('brand_id', null)" class="w-full text-left px-3 py-1.5 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 {{ !$brand_id ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : '' }}">No brand</button>
                                                </li>
                                                @foreach ($brands as $brand)
                                                    <li x-show="!search || '{{ strtolower($brand->name) }}'.includes(search.toLowerCase())">
                                                        <button type="button" @click="open = false; $wire.set('brand_id', {{ $brand->id }})" class="w-full text-left px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-700 {{ $brand_id === $brand->id ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300' }}">{{ $brand->name }}</button>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                    @if ($showAddBrand)
                                        <div class="mt-2 flex gap-2">
                                            <input type="text" wire:model="newBrandName" placeholder="Brand name..." class="flex-1 px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" @keydown.enter.prevent="$wire.addBrandInline()">
                                            <button type="button" wire:click="addBrandInline" class="px-3 py-1.5 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Add</button>
                                            <button type="button" wire:click="toggleShowAddBrand" class="px-3 py-1.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Cancel</button>
                                        </div>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Categories</label>
                                            <button type="button" wire:click="toggleShowAddCategory" class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">+ Add Category</button>
                                        </div>
                                        <div class="space-y-1 max-h-48 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-lg p-2 bg-white dark:bg-gray-800">
                                            @foreach ($categories as $cat)
                                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 py-0.5">
                                                    <input type="checkbox" wire:model="selectedCategories" value="{{ $cat->id }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                    {{ $cat->name }}
                                                </label>
                                                @foreach ($cat->children as $child)
                                                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 py-0.5 ml-4">
                                                        <input type="checkbox" wire:model="selectedCategories" value="{{ $child->id }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                        {{ $child->name }}
                                                    </label>
                                                @endforeach
                                            @endforeach
                                        </div>
                                        @if ($showAddCategory)
                                            <div class="mt-2 space-y-2 border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-gray-50 dark:bg-gray-800/50">
                                                <input type="text" wire:model="newCategoryName" placeholder="Category name..." class="w-full px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" @keydown.enter.prevent="$wire.addCategoryInline()">
                                                <select wire:model="newCategoryParentId" class="w-full px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                                    <option value="">No parent (top level)</option>
                                                    @foreach ($categories as $cat)
                                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                        @foreach ($cat->children as $child)
                                                            <option value="{{ $child->id }}">— {{ $child->name }}</option>
                                                        @endforeach
                                                    @endforeach
                                                </select>
                                                <div class="flex gap-2">
                                                    <button type="button" wire:click="addCategoryInline" class="px-3 py-1.5 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Add</button>
                                                    <button type="button" wire:click="toggleShowAddCategory" class="px-3 py-1.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Cancel</button>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tags</label>
                                        <div class="flex gap-2 mb-2">
                                            <input type="text" wire:model="newTagName" placeholder="New tag..." class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" @keydown.enter.prevent="$wire.addTag()">
                                            <button type="button" wire:click="addTag" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Add</button>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto">
                                            @foreach ($tags as $tag)
                                                <button type="button" wire:click="toggleTag({{ $tag->id }})" class="px-2 py-1 text-xs rounded-full transition-colors {{ in_array((string) $tag->id, $selectedTags) ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                                                    {{ $tag->name }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Regular Price ($)</label>
                                        <input type="number" step="0.01" wire:model="regular_price" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sale Price ($)</label>
                                        <input type="number" step="0.01" wire:model="sale_price" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sale From</label>
                                        <input type="datetime-local" wire:model="sale_price_from" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sale To</label>
                                        <input type="datetime-local" wire:model="sale_price_to" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tax Status</label>
                                    <select wire:model="tax_status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <option value="taxable">Taxable</option>
                                        <option value="shipping">Shipping Only</option>
                                        <option value="none">None</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Purchase Note</label>
                                    <textarea wire:model="purchase_note" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Thank you for your purchase!"></textarea>
                                </div>
                            </div>
                        @endif

                        {{-- INVENTORY TAB --}}
                        @if ($activeTab === 'inventory')
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SKU</label>
                                        <input type="text" wire:model="sku" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        @error('sku') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex items-end pb-2">
                                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                            <input type="checkbox" wire:model="manage_stock" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                            Manage Stock
                                        </label>
                                    </div>
                                </div>

                                @if ($manage_stock)
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stock Quantity</label>
                                            <input type="number" step="0.01" wire:model="stock_quantity" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Low Stock Threshold</label>
                                            <input type="number" step="0.01" wire:model="low_stock_amount" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        </div>
                                        <div class="flex items-end pb-2">
                                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                                <input type="checkbox" wire:model="sold_individually" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                Sold Individually
                                            </label>
                                        </div>
                                    </div>
                                @endif

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stock Status</label>
                                    <select wire:model="stock_status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <option value="instock">In Stock</option>
                                        <option value="outofstock">Out of Stock</option>
                                        <option value="onbackorder">On Backorder</option>
                                    </select>
                                </div>
                            </div>
                        @endif

                        {{-- SHIPPING TAB --}}
                        @if ($activeTab === 'shipping')
                            <div class="space-y-6">
                                <p class="text-sm text-gray-500 dark:text-gray-400 italic">Enter dimensions in your chosen unit (kg, cm).</p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Weight</label>
                                        <input type="number" step="0.01" wire:model="weight" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Length</label>
                                        <input type="number" step="0.01" wire:model="length" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Width</label>
                                        <input type="number" step="0.01" wire:model="width" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Height</label>
                                        <input type="number" step="0.01" wire:model="height" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- ATTRIBUTES TAB --}}
                        @if ($activeTab === 'attributes')
                            <div class="space-y-6">
                                {{-- Attribute Manager (create/edit attributes & their values) --}}
                                <livewire:admin.attribute-manager wire:key="attr-manager-{{ $product?->id ?? 'new' }}" />

                                <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Assign Attributes to this Product</h4>
                                </div>
                                @foreach ($attributeSelections as $index => $sel)
                                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Attribute #{{ $index + 1 }}</span>
                                            <button type="button" wire:click="removeAttributeSelection({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs text-gray-500 mb-1">Attribute</label>
                                                <select wire:change="selectAttribute({{ $index }}, $event.target.value)" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                                    <option value="">Select attribute...</option>
                                                    @foreach ($attributes as $attr)
                                                        <option value="{{ $attr->id }}" {{ (string) $sel['attribute_id'] === (string) $attr->id ? 'selected' : '' }}>{{ $attr->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        @if ($sel['attribute_id'])
                                            @php
                                                $attrModel = $attributes->firstWhere('id', (int) $sel['attribute_id']);
                                                $attrTerms = $attrModel?->terms ?? collect();
                                            @endphp
                                            <div>
                                                <label class="block text-xs text-gray-500 mb-1">Values — click to toggle</label>
                                                @if ($attrTerms->count())
                                                    <div class="flex flex-wrap gap-2">
                                                        @foreach ($attrTerms as $term)
                                                            <button type="button" wire:click="toggleAttrTerm({{ $index }}, {{ $term->id }})" class="px-3 py-1.5 text-xs rounded-full transition-colors {{ in_array((string) $term->id, $sel['term_ids']) ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-600' }}">
                                                                {{ $term->name }}
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-xs text-yellow-600 dark:text-yellow-400">No values defined for this attribute. Add terms in the Attributes manager first.</p>
                                                @endif
                                            </div>
                                            <div class="flex gap-4 text-sm">
                                                <label class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400">
                                                    <input type="checkbox" wire:model="attributeSelections.{{ $index }}.visible" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500" checked>
                                                    Visible on product page
                                                </label>
                                                <label class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400">
                                                    <input type="checkbox" wire:model="attributeSelections.{{ $index }}.for_variations" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                    Used for variations
                                                </label>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                                <button type="button" wire:click="addAttributeSelection" class="px-4 py-2 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-500 hover:border-indigo-400 hover:text-indigo-600 transition-colors">+ Add Attribute</button>
                            </div>
                        @endif

                        {{-- VARIATIONS TAB --}}
                        @if ($activeTab === 'variations')
                            <div class="space-y-6">
                                @if ($type === 'variable')
                                    <div class="flex justify-between items-center">
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Generate variations from selected attributes (marked "Used for variations").</p>
                                        <button type="button" wire:click="generateVariationsFromAttributes" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Generate Variations</button>
                                    </div>

                                    @if (count($variations))
                                        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                                            <table class="w-full text-sm">
                                                <thead>
                                                    <tr class="bg-gray-50 dark:bg-gray-800/50 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                                                        <th class="px-3 py-2">Image</th>
                                                        <th class="px-3 py-2">Attributes</th>
                                                        <th class="px-3 py-2">SKU</th>
                                                        <th class="px-3 py-2">Price</th>
                                                        <th class="px-3 py-2">Sale Price</th>
                                                        <th class="px-3 py-2">Stock</th>
                                                        <th class="px-3 py-2">Default</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                                    @foreach ($variations as $vIndex => $v)
                                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                            <td class="px-3 py-2">
                                                                <button type="button" wire:click="openVariationImagePicker({{ $vIndex }})" class="block group relative">
                                                                    @if ($v['main_image'])
                                                                        <img src="{{ Storage::url($v['main_image']) }}" class="w-10 h-10 object-cover rounded border border-gray-200 dark:border-gray-600">
                                                                        <span class="absolute inset-0 bg-black/40 flex items-center justify-center text-white text-xs opacity-0 group-hover:opacity-100 rounded transition-opacity">Change</span>
                                                                    @else
                                                                        <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded border border-dashed border-gray-300 dark:border-gray-600 flex items-center justify-center text-gray-400 hover:border-indigo-400 hover:text-indigo-400 transition-colors text-xs">+</div>
                                                                    @endif
                                                                </button>
                                                            </td>
                                                            <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-400">
                                                                @foreach ($v['attributes'] as $attrName => $termName)
                                                                    <span class="inline-block mr-1">{{ $attrName }}: <strong>{{ $termName }}</strong></span>
                                                                @endforeach
                                                            </td>
                                                            <td class="px-3 py-2"><input type="text" wire:model="variations.{{ $vIndex }}.sku" class="w-24 px-2 py-1 border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 text-xs"></td>
                                                            <td class="px-3 py-2"><input type="number" step="0.01" wire:model="variations.{{ $vIndex }}.regular_price" class="w-20 px-2 py-1 border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 text-xs"></td>
                                                            <td class="px-3 py-2"><input type="number" step="0.01" wire:model="variations.{{ $vIndex }}.sale_price" class="w-20 px-2 py-1 border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 text-xs"></td>
                                                            <td class="px-3 py-2"><input type="number" step="1" wire:model="variations.{{ $vIndex }}.stock_quantity" class="w-16 px-2 py-1 border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 text-xs"></td>
                                                            <td class="px-3 py-2"><input type="radio" name="default_variation" wire:model="variations.{{ $vIndex }}.is_default" value="1" class="text-indigo-600 focus:ring-indigo-500"></td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                @else
                                    <p class="text-sm text-gray-500 dark:text-gray-400 italic">Set product type to "Variable" to create variations.</p>
                                @endif
                            </div>
                        @endif

                        {{-- DOWNLOADS TAB --}}
                        @if ($activeTab === 'downloads')
                            <div class="space-y-4">
                                @if (in_array($type, ['downloadable', 'simple']))
                                    @foreach ($downloadables as $dIndex => $d)
                                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-3">
                                            <div class="flex items-center justify-between">
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">File #{{ $dIndex + 1 }}</span>
                                                <button type="button" wire:click="removeDownloadable({{ $dIndex }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                                            </div>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-xs text-gray-500 mb-1">File Name</label>
                                                    <input type="text" wire:model="downloadables.{{ $dIndex }}.file_name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="e.g. User Guide.pdf">
                                                </div>
                                                <div>
                                                    <label class="block text-xs text-gray-500 mb-1">File URL</label>
                                                    <input type="text" wire:model="downloadables.{{ $dIndex }}.file_url" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-xs text-gray-500 mb-1">Download Limit (0 = unlimited)</label>
                                                    <input type="number" wire:model="downloadables.{{ $dIndex }}.download_limit" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                                </div>
                                                <div>
                                                    <label class="block text-xs text-gray-500 mb-1">Download Expiry (days, 0 = never)</label>
                                                    <input type="number" wire:model="downloadables.{{ $dIndex }}.download_expiry" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    <button type="button" wire:click="addDownloadable" class="px-4 py-2 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-500 hover:border-indigo-400 hover:text-indigo-600 transition-colors">+ Add Downloadable File</button>
                                @else
                                    <p class="text-sm text-gray-500 dark:text-gray-400 italic">Set product type to "Downloadable" to add download files.</p>
                                @endif
                            </div>
                        @endif

                        {{-- CONTENT BUILDER TAB --}}
                        @if ($activeTab === 'content')
                            <livewire:admin.product-info-builder :productId="$product?->id" />
                        @endif

                        {{-- SEO TAB --}}
                        @if ($activeTab === 'seo')
                            @if ($product?->id)
                                <livewire:admin.seo-panel :seoableType="'App\Models\Product'" :seoableId="$product->id" wire:key="seo-panel-{{ $product->id }}" />
                            @else
                                <p class="text-sm text-gray-500 text-center py-8">Save the product first, then configure its SEO settings.</p>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            {{-- RIGHT SIDEBAR --}}
            <div class="lg:col-span-1 space-y-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Product Status</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Type</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100 capitalize">{{ $type }}</span>
                        </div>
                        @if ($sku)
                            <div class="flex justify-between">
                                <span class="text-gray-500 dark:text-gray-400">SKU</span>
                                <span class="font-medium text-gray-900 dark:text-gray-100">{{ $sku }}</span>
                            </div>
                        @endif
                        @if ($regular_price)
                            <div class="flex justify-between">
                                <span class="text-gray-500 dark:text-gray-400">Price</span>
                                <span class="font-medium text-gray-900 dark:text-gray-100">${{ $regular_price }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Stock</span>
                            <span class="font-medium {{ $stock_status === 'instock' ? 'text-green-600' : ($stock_status === 'outofstock' ? 'text-red-600' : 'text-yellow-600') }}">{{ ucfirst($stock_status) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="{{ asset('tinymce/tinymce.min.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof tinymce === 'undefined') return;

                const initEditor = () => {
                    const el = document.getElementById('tinymce-editor');
                    if (!el) return;
                    if (tinymce.get('tinymce-editor')) {
                        tinymce.get('tinymce-editor').destroy();
                    }
                    tinymce.init({
                        selector: '#tinymce-editor',
                        license_key: 'gpl',
                        height: 360,
                        menubar: true,
                        plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
                        toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code fullscreen | removeformat help',
                        toolbar_mode: 'sliding',
                        skin: localStorage.getItem('theme') === 'dark' ? 'oxide-dark' : 'oxide',
                        content_css: localStorage.getItem('theme') === 'dark' ? 'dark' : 'default',
                        images_upload_handler: function (blobInfo, progress) {
                            return new Promise(function (resolve, reject) {
                                const formData = new FormData();
                                formData.append('file', blobInfo.blob(), blobInfo.filename());
                                formData.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
                                fetch('/upload-editor-image', { method: 'POST', body: formData })
                                    .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                                    .then(d => { if (d.url) resolve(d.url); else reject('Upload failed'); })
                                    .catch(e => reject(e.message || 'Upload error'));
                            });
                        },
                        setup: function (editor) {
                            editor.on('change keyup setcontent', function () {
                                @this.set('description', editor.getContent());
                            });
                        }
                    });
                };

                const reconcile = () => {
                    const el = document.getElementById('tinymce-editor');
                    const existing = tinymce.get('tinymce-editor');
                    if (el) {
                        if (existing && existing.targetElm && existing.targetElm.isConnected) return;
                        if (existing) existing.destroy();
                        initEditor();
                    } else if (existing) {
                        existing.destroy();
                    }
                };

                initEditor();

                document.addEventListener('livewire:init', function () {
                    if (window.Livewire) {
                        window.Livewire.hook('commit', ({ succeed }) => {
                            succeed(() => reconcile());
                        });
                    }
                });

                document.addEventListener('livewire:navigating', function () {
                    if (tinymce.get('tinymce-editor')) {
                        tinymce.get('tinymce-editor').destroy();
                    }
                });
            });
        </script>
    </form>

    {{-- Saved Summary Modal --}}
    @if ($showSavedModal)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-lg">
                <div class="px-6 py-5 text-center">
                    <div class="mx-auto w-14 h-14 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Product {{ $savedSummary['is_new'] ? 'Created' : 'Updated' }}</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Your product has been saved successfully.</p>
                </div>

                <div class="px-6 pb-4 space-y-2 text-sm">
                    <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-gray-500 dark:text-gray-400">Name</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100 text-right max-w-[60%] truncate">{{ $savedSummary['name'] }}</span>
                    </div>
                    @if ($savedSummary['sku'])
                        <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-gray-500 dark:text-gray-400">SKU</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $savedSummary['sku'] }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-gray-500 dark:text-gray-400">Type</span>
                        <span class="font-medium text-gray-900 dark:text-gray-100 capitalize">{{ $savedSummary['type'] }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-gray-500 dark:text-gray-400">Status</span>
                        <span class="font-medium {{ $savedSummary['status'] === 'published' ? 'text-green-600 dark:text-green-400' : 'text-gray-500' }} capitalize">{{ $savedSummary['status'] }}</span>
                    </div>
                    @if ($savedSummary['price'])
                        <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-gray-500 dark:text-gray-400">Price</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">${{ number_format((float) $savedSummary['price'], 2) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-gray-500 dark:text-gray-400">Stock</span>
                        <span class="font-medium capitalize {{ $savedSummary['stock_status'] === 'instock' ? 'text-green-600' : ($savedSummary['stock_status'] === 'outofstock' ? 'text-red-600' : 'text-yellow-600') }}">{{ $savedSummary['stock_status'] }}</span>
                    </div>
                    @if ($savedSummary['categories'])
                        <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-gray-500 dark:text-gray-400">Categories</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100 text-right max-w-[60%] truncate">{{ $savedSummary['categories'] }}</span>
                        </div>
                    @endif
                    @if ($savedSummary['type'] === 'variable' && $savedSummary['variations_count'] > 0)
                        <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-gray-500 dark:text-gray-400">Variations</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $savedSummary['variations_count'] }}</span>
                        </div>
                    @endif
                </div>

                <div class="px-6 pb-6 flex flex-wrap gap-2 justify-end">
                    <button type="button" wire:click="$set('activeTab', 'content'); $set('showSavedModal', false)" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">Content Builder</button>
                    <button type="button" wire:click="$set('activeTab', 'seo'); $set('showSavedModal', false)" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">SEO Tab</button>
                    <a href="{{ route('products') }}" wire:navigate class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">All Products</a>
                    <a href="{{ route('products.create') }}" wire:navigate class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">Add New</a>
                    <button type="button" wire:click="$set('showSavedModal', false)" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors">Continue Editing</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Image Library Modal --}}
    @if ($pickerTarget)
        <div
            class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4"
            x-data
            @keydown.escape.window="$wire.set('pickerTarget', null)"
        >
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Image</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <div class="flex-1 overflow-y-auto p-6">
                    {{-- Upload area --}}
                    <div
                        x-data="{ dragging: false }"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false;
                            let files = $event.dataTransfer.files;
                            let dt = new DataTransfer();
                            for (let f of files) {
                                if (f.type.startsWith('image/')) dt.items.add(f);
                            }
                            $refs.pickerInput.files = dt.files;
                            $refs.pickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        "
                        class="mb-6"
                    >
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.pickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400"><span class="font-medium text-indigo-600 dark:text-indigo-400">Browse files</span> or drag & drop</p>
                            <input x-ref="pickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>

                    @if ($pickerNewUploads)
                        <div class="mb-4 flex flex-wrap gap-2 items-center">
                            @foreach ($pickerNewUploads as $upload)
                                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border border-gray-200 dark:border-gray-700">
                            @endforeach
                            <button wire:click="pickerUpload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                                <span wire:loading.remove>Upload & Select</span>
                                <span wire:loading>Uploading...</span>
                            </button>
                        </div>
                    @endif

                    {{-- Gallery --}}
                    @php $pickerImages = \App\Models\Image::latest()->paginate(20); @endphp
                    @if ($pickerImages->count())
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            @foreach ($pickerImages as $image)
                                <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                                    <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700 group-hover:border-indigo-400 transition-colors">
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No images yet. Upload some above.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif


</div>
