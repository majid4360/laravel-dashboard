<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Route Explorer</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">All registered routes with blade views</p>
        </div>
        <span class="text-sm text-gray-400">{{ count($routes) }} routes</span>
    </div>

    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or URI…" class="w-full sm:w-80 px-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden max-h-[70vh] overflow-y-auto">
        <table class="w-full text-sm">
            <thead class="sticky top-0 z-10">
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Route Name</th>
                    <th class="px-4 py-3">URI</th>
                    <th class="px-4 py-3">Middleware</th>
                    <th class="px-4 py-3 text-right">Open</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($routes as $route)
                    <tr class="text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-2.5">
                            <span class="text-xs font-mono bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">{{ $route['name'] }}</span>
                        </td>
                        <td class="px-4 py-2.5 font-mono text-xs text-indigo-600 dark:text-indigo-400">{{ $route['uri'] }}</td>
                        <td class="px-4 py-2.5 text-xs text-gray-500 truncate max-w-xs">{{ $route['middleware'] ?: 'web' }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <a href="{{ $route['uri'] }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline text-xs">Open →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">No routes match your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
