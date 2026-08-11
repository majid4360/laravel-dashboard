<div class="space-y-4">
    @php $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap); @endphp

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Filter by cache type…"
                   class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <select wire:model.live="action" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                <option value="">All Actions</option>
                @foreach ($actions as $a)
                    <option value="{{ $a }}">{{ ucwords(str_replace('_', ' ', $a)) }}</option>
                @endforeach
            </select>
            <select wire:model.live="status" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                <option value="">All Statuses</option>
                <option value="success">Success</option>
                <option value="error">Error</option>
            </select>
        </div>
        <div class="flex gap-2 mt-3">
            @if ($can('export'))
                <button wire:click="export" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Export CSV</button>
            @endif
            @if ($can('clear'))
                <button wire:click="clearLogs" wire:confirm="Delete all cache logs?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Clear Logs</button>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Time</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">User</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Action</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Type</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Duration</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Removed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $log->created_at?->format('M j, H:i:s') }}</td>
                            <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ ucwords(str_replace('_', ' ', $log->action)) }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $log->cache_type ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $log->status === 'success' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300' : 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300' }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $log->duration_ms !== null ? $log->duration_ms . ' ms' : '—' }}</td>
                            <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $log->files_removed ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No cache logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-800">
            {{ $logs->links() }}
        </div>
    </div>
</div>
