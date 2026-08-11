<div class="space-y-4">
    @php
        $fmt = fn (int $bytes): string => $bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B');
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
    @endphp

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search cache keys…"
                   class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <select wire:model.live="category" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                <option value="">All Categories</option>
                @foreach ($categories as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                <option value="all">All Statuses</option>
                <option value="active">Active</option>
                <option value="expired">Expired</option>
            </select>
            <select wire:model.live="sort" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                <option value="recent">Most Recent</option>
                <option value="key">Key A-Z</option>
                <option value="size">Largest</option>
                <option value="accessed">Most Accessed</option>
                <option value="expires">Expires Soonest</option>
            </select>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Key</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Category</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Type</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Size</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">TTL / Expires</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Accessed</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-gray-700 dark:text-gray-300 max-w-[260px] truncate">{{ $entry->key }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-900/30 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:text-indigo-300">{{ $categories[$entry->category] ?? $entry->category }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $entry->value_type }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $entry->size_bytes !== null ? $fmt($entry->size_bytes) : '—' }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $entry->expires_at ? $entry->expires_at->diffForHumans() : 'Persistent' }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $entry->accessed_count }}</td>
                            <td class="px-4 py-3">
                                @if ($entry->status === 'expired')
                                    <span class="text-red-600 dark:text-red-400 font-medium">Expired</span>
                                @elseif ($entry->status === 'active')
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">Active</span>
                                @else
                                    <span class="text-gray-500">Persistent</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="view('{{ $entry->key }}')" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">View</button>
                                <button x-on:click="navigator.clipboard.writeText('{{ $entry->key }}')" class="text-xs text-gray-500 hover:underline ml-2">Copy</button>
                                @if ($can('clear'))
                                    <button wire:click="delete('{{ $entry->key }}')" wire:confirm="Delete cache key?" class="text-xs text-red-600 dark:text-red-400 hover:underline ml-2">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No cache entries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-800">
            {{ $entries->links() }}
        </div>
    </div>

    {{-- View modal --}}
    @if ($viewed)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" wire:click.self="close">
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 max-w-2xl w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Cache Entry</h3>
                    <button wire:click="close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 text-xl leading-none">×</button>
                </div>
                <p class="font-mono text-xs text-gray-700 dark:text-gray-300 break-all bg-gray-100 dark:bg-gray-800 rounded-lg px-3 py-2">{{ $viewed->key }}</p>
                <dl class="grid grid-cols-2 gap-3 mt-4 text-sm">
                    <div><dt class="text-gray-500 text-xs">Category</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $categories[$viewed->category] ?? $viewed->category }}</dd></div>
                    <div><dt class="text-gray-500 text-xs">Type</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $viewed->value_type }}</dd></div>
                    <div><dt class="text-gray-500 text-xs">Size</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $viewed->size_bytes !== null ? $fmt($viewed->size_bytes) : '—' }}</dd></div>
                    <div><dt class="text-gray-500 text-xs">Created</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $viewed->created_at?->toDateTimeString() }}</dd></div>
                    <div><dt class="text-gray-500 text-xs">Expires</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $viewed->expires_at?->toDateTimeString() ?? 'Persistent' }}</dd></div>
                    <div><dt class="text-gray-500 text-xs">TTL</dt><dd class="font-medium text-gray-800 dark:text-gray-200">{{ $viewed->expires_at ? $viewed->expires_at->diffInSeconds(now()) . 's' : '—' }}</dd></div>
                </dl>
                <div class="mt-4">
                    <p class="text-gray-500 text-xs mb-1">Value Preview</p>
                    <pre class="bg-gray-100 dark:bg-gray-800 rounded-lg p-3 text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap break-all max-h-64 overflow-y-auto">{{ $viewed->value_preview }}</pre>
                </div>
            </div>
        </div>
    @endif
</div>
