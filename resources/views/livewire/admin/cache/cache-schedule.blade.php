<div class="max-w-2xl space-y-6">
    @php $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap); @endphp

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Automatic Cleanup</h3>

        <div class="space-y-4">
            <label class="flex items-center gap-3 text-sm">
                <input type="checkbox" wire:model="enabled" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600">
                <span class="text-gray-700 dark:text-gray-300">Enable automatic cache cleanup</span>
            </label>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Frequency</label>
                    <select wire:model="frequency" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                        <option value="hourly">Every Hour</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="custom">Custom Cron</option>
                    </select>
                </div>
                @if ($frequency === 'custom')
                    <div>
                        <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Cron Expression</label>
                        <input wire:model="customCron" type="text" placeholder="e.g. 0 */6 * * *"
                               class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-2">Actions</label>
                @php
                    $actionOptions = [
                        'clear_expired' => 'Clear Expired Entries',
                        'refresh_products' => 'Refresh Product Cache',
                        'refresh_categories' => 'Refresh Category Cache',
                        'refresh_homepage' => 'Refresh Homepage (Widgets)',
                        'refresh_reports' => 'Refresh Reports',
                        'refresh_settings' => 'Refresh Settings',
                        'refresh_seo' => 'Refresh SEO / Sitemap',
                    ];
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach ($actionOptions as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="actions" value="{{ $value }}"
                                   class="rounded border-gray-300 dark:border-gray-700 text-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            @if ($can('scheduled'))
                <button wire:click="save" class="px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Save Schedule</button>
            @endif
            @if ($can('clear'))
                <button wire:click="runNow" wire:confirm="Run the configured cleanup now?"
                        class="ml-2 px-4 py-2 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Run Now</button>
            @endif
        </div>
    </div>
</div>
