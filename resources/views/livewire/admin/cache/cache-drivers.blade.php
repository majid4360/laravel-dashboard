<div class="space-y-6">
    @php
        $fmt = fn (?int $bytes): string => $bytes === null ? '—' : ($bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B'));
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
    @endphp

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Active Driver: <span class="text-indigo-600 dark:text-indigo-400 capitalize">{{ $active }}</span></h3>
        @if ($can('drivers'))
            <div class="flex flex-wrap items-center gap-3">
                <select wire:model="switchTo" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                    <option value="">Select driver…</option>
                    @foreach ($available as $store)
                        <option value="{{ $store }}" @disabled($store === $active)>{{ ucfirst($store) }}@if ($store === $active) (active)@endif</option>
                    @endforeach
                </select>
                <button wire:click="switchDriver" wire:confirm="Switching cache drivers will flush the current cache. Continue?"
                        class="px-3 py-1.5 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Switch Driver</button>
                <span class="text-xs text-gray-500 dark:text-gray-400">Changing drivers writes to .env and clears the config cache.</span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($drivers as $driver)
            <div class="bg-white dark:bg-gray-900 rounded-xl border p-5 {{ $driver['active'] ? 'border-indigo-500 dark:border-indigo-500 ring-1 ring-indigo-500/30' : 'border-gray-200 dark:border-gray-800' }}">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100 capitalize">{{ $driver['name'] }}</h4>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium
                        {{ $driver['status'] === 'ok' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300' : 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $driver['status'] === 'ok' ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                        {{ $driver['status'] === 'ok' ? 'Connected' : 'Unavailable' }}
                    </span>
                </div>

                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Connection</dt><dd class="font-medium text-gray-800 dark:text-gray-200 capitalize">{{ $driver['name'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Entries</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $driver['entries'] ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Memory Usage</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $fmt($driver['memory_bytes'] ?? null) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Latency</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $driver['latency_ms'] !== null ? $driver['latency_ms'] . ' ms' : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Version</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $driver['version'] ?? '—' }}</dd></div>
                </dl>

                @if ($driver['active'])
                    <p class="mt-3 text-xs font-medium text-indigo-600 dark:text-indigo-400">● Currently active</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
