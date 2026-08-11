<div class="space-y-6">
    @php $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap); @endphp

    @if ($can('manage'))
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">{{ $editingId === null ? 'New Smart Rule' : ($editingId === 0 ? 'New Smart Rule' : 'Edit Smart Rule') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Event</label>
                    <input wire:model="editEvent" type="text" placeholder="e.g. product.created"
                           class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Caches to Invalidate</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($cacheTypes as $id => $label)
                            <label class="inline-flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                <input type="checkbox" wire:model="editTypes" value="{{ $id }}"
                                       class="rounded border-gray-300 dark:border-gray-700 text-indigo-600">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="flex gap-2 mt-4">
                <button wire:click="save" class="px-4 py-2 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Save Rule</button>
                @if ($editingId !== null)
                    <button wire:click="cancel" class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100">Cancel</button>
                @endif
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Event</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Invalidates</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($rules as $rule)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ $rule->event }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ((array) $rule->cache_types as $type)
                                        <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $cacheTypes[$type] ?? $type }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <button wire:click="toggle({{ $rule->id }})"
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $rule->is_enabled ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rule->is_enabled ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                    {{ $rule->is_enabled ? 'Enabled' : 'Disabled' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($can('manage'))
                                    <button wire:click="edit({{ $rule->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Edit</button>
                                    <button wire:click="delete({{ $rule->id }})" wire:confirm="Delete this rule?" class="text-xs text-red-600 dark:text-red-400 hover:underline ml-2">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No smart rules configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
