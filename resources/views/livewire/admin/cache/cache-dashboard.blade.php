<div class="space-y-6" wire:poll.10s>
    @php
        $fmt = function (int $bytes): string {
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = 0;
            while ($bytes >= 1024 && $i < 4) { $bytes /= 1024; $i++; }
            return round($bytes, 1) . ' ' . $units[$i];
        };
        $can = fn (string $cap) => app(\App\Services\Cache\CacheManager::class)->can($cap);
    @endphp

    @if ($progress)
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="flex items-center justify-between text-sm mb-2">
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $progress['label'] }}</span>
                <span class="text-gray-500">{{ $progress['pct'] }}%</span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                <div class="bg-indigo-600 h-2.5 rounded-full transition-all" style="width: {{ $progress['pct'] }}%"></div>
            </div>
        </div>
    @endif

    {{-- Overview cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Total Cache Size</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $fmt((int) ($stats['total_size'] ?? 0)) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Total Cache Entries</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format((int) ($stats['total_entries'] ?? 0)) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Cache Hit Rate</p>
            <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['hit_rate'] ?? 0 }}%</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Cache Miss Rate</p>
            <p class="text-xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ $stats['miss_rate'] ?? 0 }}%</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Expired Entries</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format((int) ($stats['expired_entries'] ?? 0)) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Active Cache Driver</p>
            <p class="text-xl font-bold text-indigo-600 dark:text-indigo-400 mt-1 capitalize">{{ $stats['driver'] ?? 'database' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Last Cache Clear</p>
            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-2">{{ $stats['last_clear_at'] ? \Illuminate\Support\Carbon::parse($stats['last_clear_at'])->diffForHumans() : 'Never' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Last Automatic Cleanup</p>
            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 mt-2">{{ $stats['last_cleanup_at'] ? \Illuminate\Support\Carbon::parse($stats['last_cleanup_at'])->diffForHumans() : 'Never' }}</p>
        </div>
    </div>

    {{-- Health --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Cache Health</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($checks as $check)
                <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 px-4 py-2.5">
                    <div class="flex items-center gap-2">
                        @if ($check['status'] === 'ok')
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        @elseif ($check['status'] === 'warning')
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        @else
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                        @endif
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $check['label'] }}</span>
                    </div>
                    <span class="text-xs text-gray-500">{{ $check['detail'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Charts --}}
    @if ($snapshots->count())
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Cache Usage Over Time</h3>
                <div id="cacheUsageChart" wire:ignore></div>
            </div>
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Hit vs Miss Ratio</h3>
                <div id="cacheRatioChart" wire:ignore></div>
            </div>
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Cache Growth (entries)</h3>
                <div id="cacheGrowthChart" wire:ignore></div>
            </div>
        </div>

        <script type="application/json" id="cacheChartData">@php echo json_encode([
            'usage' => $usageSeries,
            'entries' => $entriesSeries,
            'hitRate' => $hitRateSeries,
            'hits' => (int) ($stats['hits'] ?? 0),
            'misses' => (int) ($stats['misses'] ?? 0),
            'avgLifetime' => (int) $avgLifetime,
        ]); @endphp</script>
    @endif

    {{-- Quick clear + notifications --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Quick Actions</h3>
            <div class="flex flex-wrap gap-2">
                <button wire:click="clearAll" wire:confirm="Clear ALL caches? This is destructive." class="px-3 py-1.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Clear All</button>
                <button wire:click="clear('app')" wire:confirm="Clear the application cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Application</button>
                <button wire:click="clear('config')" wire:confirm="Clear the config cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Config</button>
                <button wire:click="clear('route')" wire:confirm="Clear the route cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Route</button>
                <button wire:click="clear('view')" wire:confirm="Clear compiled views?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Views</button>
                <button wire:click="clear('event')" wire:confirm="Clear the event cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Events</button>
                <button wire:click="clear('product')" wire:confirm="Clear the product cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Products</button>
                <button wire:click="clear('search')" wire:confirm="Clear the search cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Search</button>
                <button wire:click="clear('menu')" wire:confirm="Clear the menu cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Menus</button>
                <button wire:click="clear('image')" wire:confirm="Clear generated image variants?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">Images</button>
                <button wire:click="clear('pwa')" wire:confirm="Clear the PWA cache?" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-100">PWA</button>
                @if ($can('warm'))
                    <button wire:click="warm" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white">Warm Caches</button>
                @endif
            </div>

            @if ($notifications->isNotEmpty())
                <div class="mt-4">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Notifications</h4>
                    @foreach ($notifications as $note)
                        <div class="flex items-start gap-2 text-sm rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 px-3 py-2 mb-2">
                            <span class="text-amber-600 dark:text-amber-400 mt-0.5">⚠</span>
                            <span class="text-gray-700 dark:text-gray-300">{{ $note->message }}</span>
                        </div>
                    @endforeach
                    <a href="{{ route('cache.notifications') }}" wire:navigate class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">View all notifications</a>
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Cache Categories</h3>
            @foreach ($categories as $group => $items)
                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mt-3 mb-1">{{ $group }}</p>
                <ul class="space-y-1">
                    @foreach ($items as $cat)
                        <li class="text-sm text-gray-600 dark:text-gray-400 flex items-center justify-between">
                            <span>{{ $cat['label'] }}</span>
                            @if ($can('clear') && in_array('clear', $cat['actions']))
                                <button wire:click="clear('{{ $cat['id'] }}')" wire:confirm="Clear {{ $cat['label'] }}?" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">clear</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>

    @script
    <script>
        const cacheCharts = {};

        function cacheChartOptions(type) {
            const data = JSON.parse(document.getElementById('cacheChartData').textContent);
            const base = {
                chart: { type, height: 220, toolbar: { show: false }, background: 'transparent' },
                stroke: { curve: 'smooth', width: 2 },
                grid: { borderColor: '#e5e7eb' },
                xaxis: { type: 'datetime', labels: { show: false } },
                yaxis: { labels: { style: { colors: ['#9ca3af'] } } },
                theme: { mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
            };

            if (type === 'donut') {
                return {
                    chart: { type: 'donut', height: 220, background: 'transparent' },
                    labels: ['Hits', 'Misses'],
                    series: [data.hits, data.misses],
                    colors: ['#10b981', '#f59e0b'],
                    legend: { position: 'bottom' },
                    theme: { mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
                };
            }

            return base;
        }

        function renderCacheCharts() {
            const el = document.getElementById('cacheChartData');
            if (!el) return;
            const data = JSON.parse(el.textContent);

            const targets = {
                cacheUsageChart: { type: 'area', series: [{ name: 'Bytes', data: data.usage }] },
                cacheRatioChart: { type: 'donut', series: [data.hits, data.misses] },
                cacheGrowthChart: { type: 'line', series: [{ name: 'Entries', data: data.entries }] },
            };

            Object.entries(targets).forEach(([id, cfg]) => {
                const container = document.getElementById(id);
                if (!container) return;
                if (cacheCharts[id]) {
                    if (cfg.type === 'donut') cacheCharts[id].updateSeries(cfg.series);
                    else cacheCharts[id].updateSeries(cfg.series);
                } else {
                    const options = cacheChartOptions(cfg.type);
                    options.series = cfg.series;
                    const chart = new ApexCharts(container, options);
                    cacheCharts[id] = chart;
                    chart.render();
                }
            });
        }

        document.addEventListener('livewire:init', () => {
            renderCacheCharts();
            Livewire.hook('morph.updated', () => renderCacheCharts());
        });
    </script>
    @endscript
</div>
