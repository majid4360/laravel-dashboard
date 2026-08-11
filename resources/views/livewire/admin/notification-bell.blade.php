<div x-data="{ open: false }" class="relative inline-block">
    <button x-on:click="open = !open" class="relative p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @php $count = $this->unreadCount(); @endphp
        @if ($count > 0)
            <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[9px] font-bold flex items-center justify-center rounded-full">{{ $count }}</span>
        @endif
    </button>

    <div x-show="open" @click.away="open = false"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-1"
         class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 z-50 overflow-hidden" style="display: none;">

        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">Notifications</span>
            @if ($this->unreadCount())
                <button wire:click="markAllRead" class="text-xs text-indigo-600 hover:underline">Mark all read</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto">
            @forelse ($notifs as $n)
                <a href="{{ $n->url ?: '#' }}" class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors {{ $n->read_at ? 'opacity-70' : 'bg-indigo-50/50 dark:bg-indigo-900/10' }}" wire:navigate wire:click="markRead({{ $n->id }})">
                    <span class="mt-1 w-2 h-2 rounded-full {{ $n->read_at ? 'bg-gray-300 dark:bg-gray-600' : 'bg-indigo-500' }} shrink-0"></span>
                    <div class="min-w-0">
                        <div class="text-sm text-gray-900 dark:text-gray-100 truncate">{{ $n->title }}</div>
                        @if ($n->message)
                            <div class="text-xs text-gray-500 truncate mt-0.5">{{ $n->message }}</div>
                        @endif
                        <div class="text-[11px] text-gray-400 mt-1">{{ $n->created_at->diffForHumans() }}</div>
                    </div>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-sm text-gray-500">No notifications yet.</div>
            @endforelse
        </div>
    </div>
</div>
