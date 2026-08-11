<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search 404 URLs..." class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 w-64">
        <button wire:click="clearAll" class="text-sm text-red-600 hover:text-red-800">Clear All Logs</button>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">URL</th>
                        <th class="px-4 py-3">Hits</th>
                        <th class="px-4 py-3">Referrer</th>
                        <th class="px-4 py-3">IP</th>
                        <th class="px-4 py-3">First Seen</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm font-medium text-red-600 dark:text-red-400">{{ $log->url }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $log->hit_count }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 truncate max-w-[200px]">{{ $log->referrer ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $log->ip ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                                <button wire:click="createRedirect({{ $log->id }})" class="text-indigo-600 hover:text-indigo-800">Create Redirect</button>
                                <button wire:click="delete({{ $log->id }})" class="ml-2 text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No 404s logged. 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $logs->links(data: ['scrollTo' => false]) }}</div>
</div>
