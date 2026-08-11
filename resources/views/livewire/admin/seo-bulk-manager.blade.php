<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4 h-fit">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Bulk Actions</h2>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title Prefix</label>
                <input type="text" wire:model="bulkTitlePrefix" placeholder="Best " class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title Suffix</label>
                <input type="text" wire:model="bulkTitleSuffix" placeholder=" | My Store" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Meta Description (override)</label>
                <textarea wire:model="bulkDescription" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Robots</label>
                <select wire:model="bulkRobots" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">— No change —</option>
                    <option value="index">Index</option>
                    <option value="noindex">No Index</option>
                </select>
            </div>
            <button wire:click="applyBulk" {{ $isProcessing ? 'disabled' : '' }} class="w-full px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                {{ $isProcessing ? "Processing... {$processed}" : 'Apply to ' . count(array_filter($selected ?? [])) . ' Selected' }}
            </button>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center gap-2 mb-4">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search products..." class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <select wire:model.live="filterScore" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All</option>
                    <option value="missing">Missing SEO</option>
                </select>
                <button wire:click="toggleSelectAll" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg">{{ $selectAll ? 'Deselect All' : 'Select All' }}</button>
            </div>

            <div class="space-y-2 max-h-[600px] overflow-y-auto">
                @forelse ($products as $product)
                    <div class="flex items-center gap-3 p-3 border border-gray-200 dark:border-gray-700 rounded-lg">
                        <input type="checkbox" wire:click="toggleSelect({{ $product->id }})" {{ ($selected[$product->id] ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $product->name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $product->seoMeta?->title ?: 'No SEO title set' }}</p>
                        </div>
                        @if ($product->seoMeta?->score)
                            <span class="text-xs font-bold px-2 py-0.5 rounded {{ $product->seoMeta->score >= 70 ? 'bg-green-100 dark:bg-green-900/30 text-green-700' : 'bg-yellow-100 text-yellow-800' }}">{{ $product->seoMeta->score }}</span>
                        @else
                            <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-500">—</span>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-6">No products found.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $products->links(data: ['scrollTo' => false]) }}</div>
        </div>
    </div>
</div>
