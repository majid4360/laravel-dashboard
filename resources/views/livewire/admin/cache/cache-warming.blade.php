<div class="max-w-2xl space-y-6">
    @php
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
        $targets = [
            'warmHomepage' => 'Homepage Widgets',
            'warmCategories' => 'Category Trees',
            'warmFeatured' => 'Featured Products',
            'warmPopular' => 'Popular Products',
            'warmProductPages' => 'Product Pages',
            'warmMenus' => 'Navigation Menus',
            'warmSettings' => 'Application Settings',
            'warmSitemap' => 'SEO Sitemap',
        ];
    @endphp

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Warming Targets</h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">Last warmed: {{ $lastWarm ? \Illuminate\Support\Carbon::parse($lastWarm)->diffForHumans() : 'Never' }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($targets as $prop => $label)
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="{{ $prop }}" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600">
                    {{ $label }}
                </label>
            @endforeach
        </div>

        @if ($can('manage'))
            <button wire:click="save" class="mt-4 px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Save Targets</button>
        @endif
    </div>

    @if ($can('warm'))
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Run Warming</h3>
            <div class="flex flex-wrap gap-2">
                <button wire:click="warmNow('')" wire:confirm="Warm all enabled caches now?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Warm All</button>
                <button wire:click="warmNow('widget')" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Homepage</button>
                <button wire:click="warmNow('category')" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Categories</button>
                <button wire:click="warmNow('product')" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Products</button>
                <button wire:click="warmNow('menu')" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Menus</button>
                <button wire:click="warmNow('seo')" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Sitemap</button>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">Tip: warm caches after a full clear or during off-peak hours to keep the first visitor request fast.</p>
        </div>
    @endif
</div>
