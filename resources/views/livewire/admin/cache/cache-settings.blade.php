<div class="max-w-3xl space-y-6">
    @php $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap); @endphp

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">General</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Default TTL (seconds)</label>
                <input wire:model="defaultTtl" type="number" min="0" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Cache Prefix</label>
                <input wire:model="cachePrefix" type="text" placeholder="e.g. myapp_"
                       class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Max Cache Size (MB)</label>
                <input wire:model="maxCacheSizeMb" type="number" min="1" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Cache Driver</label>
                <select wire:model="cacheDriver" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                    @foreach ($available as $store)
                        <option value="{{ $store }}">{{ ucfirst($store) }}@if ($store === $active) (active)@endif</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="enableWarming" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Enable cache warming
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="enableAutomaticCleanup" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Enable automatic cleanup
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="compressionEnabled" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Enable cache compression
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="logOperations" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Log cache operations
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="enableStatistics" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Enable statistics tracking
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="enableDebug" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Enable debug mode
            </label>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Alerts</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Size Threshold (MB)</label>
                <input wire:model="sizeThresholdMb" type="number" min="1" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Hit-Rate Drop Threshold (%)</label>
                <input wire:model="hitRateDropThreshold" type="number" min="0" max="100" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Email Alerts To</label>
                <input wire:model="emailAlertsTo" type="email" placeholder="admin@example.com"
                       class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            </div>
        </div>
        <label class="flex items-center gap-2 mt-4 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" wire:model="emailAlerts" class="rounded border-gray-300 dark:border-gray-700 text-indigo-600"> Send email alerts when thresholds are crossed
        </label>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">API Access</h3>
        <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">API Token</label>
        <div class="flex gap-2">
            <input wire:model="apiToken" type="text" readonly
                   class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
            @if ($can('manage'))
                <button wire:click="regenerateToken" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Regenerate</button>
            @endif
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Send this token as a Bearer token to /api/cache/* endpoints.</p>
    </div>

    @if ($can('manage'))
        <button wire:click="save" class="px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Save Settings</button>
    @endif
</div>
