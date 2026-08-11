<div class="space-y-6">
    @php
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
        $fmt = fn (int $bytes): string => $bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B');
    @endphp

    @if ($can('manage'))
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">{{ $editId === null ? 'Register Server' : ($editId === 0 ? 'Register Server' : 'Edit Server') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Name</label>
                    <input wire:model="name" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Hostname</label>
                    <input wire:model="hostname" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Base URL (remote)</label>
                    <input wire:model="baseUrl" type="text" placeholder="https://example.com"
                           class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">API Token (remote)</label>
                    <input wire:model="apiToken" type="text" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Driver</label>
                    <input wire:model="driver" type="text" placeholder="database" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                </div>
            </div>
            <div class="flex gap-2 mt-4">
                <button wire:click="save" class="px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Save Server</button>
                @if ($editId !== null)
                    <button wire:click="cancel" class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Cancel</button>
                @endif
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($servers as $server)
            <div class="bg-white dark:bg-gray-900 rounded-xl border p-5 {{ $server->is_current ? 'border-indigo-500 ring-1 ring-indigo-500/30' : 'border-gray-200 dark:border-gray-800' }}">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="font-semibold text-gray-900 dark:text-gray-100">{{ $server->name }}</h4>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium
                        {{ $server->status === 'ok' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $server->status === 'ok' ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                        {{ $server->is_current ? 'Current server' : ucfirst($server->status ?? 'offline') }}
                    </span>
                </div>

                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Hostname</dt><dd class="font-medium text-gray-800 dark:text-gray-200 font-mono text-xs">{{ $server->hostname ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Driver</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $server->driver ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Last Seen</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $server->last_seen_at?->diffForHumans() ?? 'Never' }}</dd></div>
                </dl>

                <div class="flex gap-2 mt-4">
                    @if ($can('clear'))
                        <button wire:click="clearOn({{ $server->id }})" wire:confirm="Clear caches on {{ $server->name }}?" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Clear</button>
                    @endif
                    @if ($can('manage'))
                        <button wire:click="edit({{ $server->id }})" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Edit</button>
                        <button wire:click="delete({{ $server->id }})" wire:confirm="Remove this server?" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Remove</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
