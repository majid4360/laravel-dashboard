<div>
    @if ($message)
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ $message }}</div>
    @endif

    <div class="flex flex-wrap gap-2 mb-6">
        @php
            $tabs = [
                'general' => 'Website',
                'homepage' => 'Homepage',
                'templates' => 'Default Templates',
                'robots' => 'Robots.txt',
                'sitemap' => 'Sitemap',
                'local' => 'Local SEO',
                'analytics' => 'Analytics & Scripts',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button wire:click="setTab('{{ $key }}')"
                    class="px-3 py-1.5 text-sm rounded-lg border transition-colors {{ $activeTab === $key ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-indigo-300' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        @if ($activeTab === 'general')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Website Information</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Website Name</label><input type="text" wire:model="settings.website_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alternate Name</label><input type="text" wire:model="settings.website_alternate_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Website Description</label><textarea wire:model="settings.website_description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Separator</label>
                    <select wire:model="settings.default_separator" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="|">|</option>
                        <option value="-">-</option>
                        <option value="•">•</option>
                        <option value="::">::</option>
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Logo URL</label><input type="text" wire:model="settings.logo_url" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
        @endif

        @if ($activeTab === 'homepage')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Homepage SEO</h2>
            <div class="grid grid-cols-1 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Homepage Title</label><input type="text" wire:model="settings.homepage_title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Homepage Description</label><textarea wire:model="settings.homepage_description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Homepage Keywords</label><input type="text" wire:model="settings.homepage_keywords" placeholder="comma separated" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Canonical URL</label><input type="text" wire:model="settings.homepage_canonical" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Open Graph Image</label><input type="text" wire:model="settings.homepage_og_image" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Twitter Image</label><input type="text" wire:model="settings.homepage_twitter_image" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                </div>
            </div>
        @endif

        @if ($activeTab === 'templates')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-2">Default Metadata Templates</h2>
            <p class="text-xs text-gray-500 mb-4">Available variables: <code>{title}</code> <code>{site_name}</code> <code>{product_name}</code> <code>{category}</code> <code>{brand}</code> <code>{price}</code> <code>{author}</code> <code>{date}</code> <code>{year}</code> <code>{separator}</code></p>
            <div class="grid grid-cols-1 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Title Template</label><input type="text" wire:model="settings.default_title_template" value="{title} {separator} {site_name}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Product Title Template</label><input type="text" wire:model="settings.product_title_template" value="Buy {product_name} Online {separator} {site_name}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Title Template</label><input type="text" wire:model="settings.category_title_template" value="{category} Products {separator} {site_name}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Description Template</label><textarea wire:model="settings.default_description_template" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
            </div>
        @endif

        @if ($activeTab === 'robots')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Robots.txt</h2>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Disallowed Paths (JSON array)</label>
                <input type="text" wire:model="settings.robots_disallow" value="[]" placeholder='["/admin", "/checkout"]' class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono text-sm">
                <p class="text-xs text-gray-500 mt-2">Preview:</p>
                <pre class="mt-2 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg text-xs text-gray-700 dark:text-gray-300 overflow-x-auto">{{ app(\App\Services\Seo\SeoService::class)->robotsTxt() }}</pre>
            </div>
        @endif

        @if ($activeTab === 'sitemap')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">XML Sitemap</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.sitemap_include_products" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Include Products
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.sitemap_include_categories" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Include Categories
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.sitemap_include_posts" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Include Blog Posts
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.sitemap_include_brands" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Include Brands
                </label>
            </div>
            <p class="text-xs text-gray-500 mt-3">Sitemap available at <a href="/sitemap.xml" target="_blank" class="text-indigo-600 hover:underline">/sitemap.xml</a>. Automatically regenerates from live content.</p>
        @endif

        @if ($activeTab === 'local')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Local Business SEO</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Business Name</label><input type="text" wire:model="settings.local_business_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Street Address</label><input type="text" wire:model="settings.local_address" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">City</label><input type="text" wire:model="settings.local_city" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label><input type="text" wire:model="settings.local_phone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label><input type="text" wire:model="settings.local_email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Opening Hours</label><input type="text" wire:model="settings.local_hours" placeholder="Mo-Fr 09:00-18:00" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Latitude</label><input type="text" wire:model="settings.local_lat" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Longitude</label><input type="text" wire:model="settings.local_lng" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
        @endif

        @if ($activeTab === 'analytics')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Analytics &amp; Scripts</h2>
            <div class="space-y-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Header Scripts</label><textarea wire:model="settings.header_scripts" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono text-sm"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Body Scripts</label><textarea wire:model="settings.body_scripts" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono text-sm"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Footer Scripts</label><textarea wire:model="settings.footer_scripts" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono text-sm"></textarea></div>
                <p class="text-xs text-gray-500">Use for Google Analytics, Tag Manager, Meta Pixel, Microsoft Clarity, or custom tracking snippets.</p>
            </div>
        @endif

        <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-800">
            <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Settings</button>
        </div>
    </div>
</div>
