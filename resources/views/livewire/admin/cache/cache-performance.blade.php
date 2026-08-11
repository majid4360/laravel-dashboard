<div class="space-y-6" wire:poll.15s>
    @php
        $fmt = fn (?int $bytes): string => $bytes === null ? '—' : ($bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? round($bytes / 1024, 1) . ' KB' : $bytes . ' B'));
        $activeInspect = $drivers->inspect($drivers->active());
    @endphp

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Response (latency)</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $activeInspect['latency_ms'] !== null ? $activeInspect['latency_ms'] . ' ms' : '—' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Memory Usage</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $fmt($activeInspect['memory_bytes'] ?? null) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Disk Cache Size</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $fmt($diskBytes) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400">Avg Entry Lifetime</p>
            <p class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $avgTtl ? round($avgTtl / 3600, 1) . ' h' : '—' }}</p>
        </div>
    </div>

    @if (count($hitRateSeries))
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Hit Rate Over Time</h3>
            <div id="perfHitRateChart" wire:ignore></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Entry Count Over Time</h3>
            <div id="perfEntriesChart" wire:ignore></div>
        </div>
        <script type="application/json" id="perfChartData">@json([
            'hitRate' => $hitRateSeries,
            'entries' => $entriesSeries,
        ])</script>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Largest Cache Keys</h3>
            <ul class="space-y-2">
                @forelse ($largest as $entry)
                    <li class="flex items-center justify-between text-sm gap-3">
                        <span class="font-mono text-xs text-gray-700 dark:text-gray-300 truncate">{{ $entry->key }}</span>
                        <span class="text-xs text-gray-500 shrink-0">{{ $fmt($entry->size_bytes) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">No entries yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Most Accessed</h3>
            <ul class="space-y-2">
                @forelse ($mostAccessed as $entry)
                    <li class="flex items-center justify-between text-sm gap-3">
                        <span class="font-mono text-xs text-gray-700 dark:text-gray-300 truncate">{{ $entry->key }}</span>
                        <span class="text-xs text-gray-500 shrink-0">{{ $entry->accessed_count }} hits</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">No entries yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Least Used</h3>
            <ul class="space-y-2">
                @forelse ($leastUsed as $entry)
                    <li class="flex items-center justify-between text-sm gap-3">
                        <span class="font-mono text-xs text-gray-700 dark:text-gray-300 truncate">{{ $entry->key }}</span>
                        <span class="text-xs text-gray-500 shrink-0">{{ $entry->accessed_count }} hits</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">No entries yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @script
    <script>
        const perfCharts = {};
        function renderPerfCharts() {
            const el = document.getElementById('perfChartData');
            if (!el) return;
            const data = JSON.parse(el.textContent);
            const targets = {
                perfHitRateChart: { name: 'Hit Rate (%)', data: data.hitRate },
                perfEntriesChart: { name: 'Entries', data: data.entries },
            };
            Object.entries(targets).forEach(([id, cfg]) => {
                const container = document.getElementById(id);
                if (!container) return;
                if (perfCharts[id]) {
                    perfCharts[id].updateSeries([{ name: cfg.name, data: cfg.data }]);
                } else {
                    const chart = new ApexCharts(container, {
                        chart: { type: 'line', height: 200, toolbar: { show: false }, background: 'transparent' },
                        stroke: { curve: 'smooth', width: 2 },
                        grid: { borderColor: '#e5e7eb' },
                        xaxis: { type: 'datetime', labels: { show: false } },
                        yaxis: { labels: { style: { colors: ['#9ca3af'] } } },
                        theme: { mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
                        series: [{ name: cfg.name, data: cfg.data }],
                    });
                    perfCharts[id] = chart;
                    chart.render();
                }
            });
        }
        document.addEventListener('livewire:init', () => {
            renderPerfCharts();
            Livewire.hook('morph.updated', () => renderPerfCharts());
        });
    </script>
    @endscript
</div>
