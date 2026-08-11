<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Search</h1>

    <form wire:submit.prevent="search" class="flex gap-2">
        <input
            type="text"
            wire:model.live.debounce.300ms="q"
            wire:keydown.enter="search"
            placeholder="Search products, orders, customers, pages, services…"
            autofocus
            class="flex-1 px-4 py-3 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
        >
        <button type="submit" class="px-5 py-3 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Search</button>
    </form>
    <p class="text-xs text-gray-500 dark:text-gray-400">
        Operators: <code class="text-indigo-600 dark:text-indigo-400">product:iphone</code> ·
        <code class="text-indigo-600 dark:text-indigo-400">order:2541</code> ·
        <code class="text-indigo-600 dark:text-indigo-400">customer:majid</code> ·
        <code class="text-indigo-600 dark:text-indigo-400">sku:ABC-100</code> ·
        <code class="text-indigo-600 dark:text-indigo-400">page:contact</code>
    </p>

    {{-- Recent searches --}}
    @if (count($recent))
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-xs font-semibold text-gray-500 uppercase">Recent searches</h2>
                <button wire:click="clearHistory" class="text-xs text-red-500 hover:underline">Clear history</button>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($recent as $row)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                        @if ($row['pinned']) <span class="text-amber-500">★</span> @endif
                        <button wire:click="useRecent({{ $row['id'] }})" class="hover:underline">{{ $row['query'] }}</button>
                        <span class="text-gray-400">×{{ $row['hits'] }}</span>
                        <button wire:click="togglePin({{ $row['id'] }})" class="text-gray-400 hover:text-amber-500" title="{{ $row['pinned'] ? 'Unpin' : 'Pin' }}">📌</button>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filters --}}
    @if (count($categories) > 1)
        <div class="flex flex-wrap gap-2">
            <button wire:click="setCategory(null)" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ $category === null ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300' }}">All</button>
            @foreach ($categories as $id => $cat)
                <button wire:click="setCategory('{{ $id }}')" class="px-3 py-1.5 text-xs font-medium rounded-lg {{ $category === $id ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300' }}">
                    {{ $cat['icon'] }} {{ $cat['label'] }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Results --}}
    @if ($q === '')
        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
            <div class="text-4xl mb-2">🔍</div>
            <p class="text-sm">Type above to search across the dashboard.</p>
        </div>
    @elseif ($total === 0)
        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
            <div class="text-4xl mb-2">🕳️</div>
            <p class="text-sm">No results for <strong class="text-gray-700 dark:text-gray-200">{{ $q }}</strong>.</p>
        </div>
    @else
        <p class="text-xs text-gray-500">{{ $total }} result{{ $total === 1 ? '' : 's' }} for "{{ $q }}"</p>
        <div class="space-y-6">
            @foreach ($groups as $id => $group)
                <section class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                            {{ $group['icon'] }} {{ $group['category'] }}
                        </h2>
                        <span class="text-xs text-gray-500">{{ count($group['items']) }}</span>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($group['items'] as $item)
                            <a href="{{ $item['url'] }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ $item['title'] }}</div>
                                    <div class="text-xs text-gray-500 truncate">{{ $item['subtitle'] }}</div>
                                </div>
                                <span class="text-xs text-gray-400 hidden sm:block">{{ optional($item['updated'])->diffForHumans() }}</span>
                                <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ in_array($item['status'], ['active', 'published', 'paid', 'delivered', 'completed']) ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : (in_array($item['status'], ['inactive', 'cancelled', 'failed', 'outofstock']) ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400') }} capitalize">{{ $item['status'] ?? '' }}</span>
                                <span class="text-indigo-600 dark:text-indigo-400 text-xs font-medium">Open →</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
