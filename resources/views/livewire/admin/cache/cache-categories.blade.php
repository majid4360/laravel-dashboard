<div class="space-y-6">
    @php
        $fmt = fn (int $bytes): string => $bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B');
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
    @endphp

    @foreach ($grouped as $group => $cats)
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-3">{{ $group }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($cats as $cat)
                    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="font-semibold text-gray-900 dark:text-gray-100">{{ $cat['label'] }}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $cat['description'] }}</p>
                            </div>
                            @if ($cat['id'] === 'app')
                                <span class="inline-flex items-center rounded-full bg-red-50 dark:bg-red-900/30 px-2 py-0.5 text-xs font-medium text-red-700 dark:text-red-300">Full flush</span>
                            @endif
                        </div>

                        @php $est = $estimates[$cat['id']] ?? null; @endphp
                        @if ($est && $est['count'] !== null)
                            <div class="flex gap-4 mt-4 text-xs text-gray-500 dark:text-gray-400">
                                <span>{{ $est['count'] }} entries</span>
                                <span>{{ $fmt($est['size']) }}</span>
                            </div>
                        @endif

                        @if ($can('clear') && in_array('clear', $cat['actions']))
                            <div class="flex gap-2 mt-4">
                                <button wire:click="clear('{{ $cat['id'] }}')" wire:confirm="Clear {{ $cat['label'] }}?"
                                        class="px-3 py-1.5 text-xs font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Clear</button>
                                @if (in_array('refresh', $cat['actions']))
                                    <button wire:click="refresh('{{ $cat['id'] }}')" wire:confirm="Refresh {{ $cat['label'] }}? (clears and rebuilds)"
                                            class="px-3 py-1.5 text-xs font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Refresh</button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
