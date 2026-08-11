<div class="space-y-4">
    @php $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap); @endphp

    <div class="flex items-center justify-between">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $unread }} unread notification{{ $unread === 1 ? '' : 's' }}</p>
        <button wire:click="markAllRead" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Mark All Read</button>
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $note)
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4 flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                            {{ $note->type === 'error' ? 'bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300' : ($note->type === 'warning' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300' : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300') }}">
                            {{ $note->type }}
                        </span>
                        @if (!$note->read_at)
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300 mt-2">{{ $note->message }}</p>
                    <p class="text-xs text-gray-400 mt-1">{{ $note->created_at?->diffForHumans() }}</p>
                </div>
                <div class="flex gap-2 shrink-0">
                    @if (!$note->read_at)
                        <button wire:click="markRead({{ $note->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Mark read</button>
                    @endif
                    @if ($can('manage'))
                        <button wire:click="delete({{ $note->id }})" wire:confirm="Delete this notification?" class="text-xs text-red-600 dark:text-red-400 hover:underline">Delete</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-8 text-center text-gray-500 dark:text-gray-400 text-sm">No cache notifications.</div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
