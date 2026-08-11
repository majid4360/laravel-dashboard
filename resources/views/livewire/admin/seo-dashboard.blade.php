<div class="space-y-6">
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
        @php
            $cards = [
                ['label' => 'SEO Health Score', 'value' => $health['score'] . '/100', 'color' => $health['score'] >= 80 ? 'text-green-600' : ($health['score'] >= 50 ? 'text-yellow-600' : 'text-red-600')],
                ['label' => 'Indexed Content', 'value' => number_format($totalContent)],
                ['label' => 'Missing SEO Title', 'value' => number_format($missingTitle)],
                ['label' => 'Missing Meta Description', 'value' => number_format($missingDesc)],
                ['label' => 'Duplicate Titles', 'value' => number_format($duplicateTitles)],
                ['label' => 'Broken Links (404)', 'value' => number_format($brokenLinks)],
                ['label' => 'Redirects', 'value' => number_format($redirects)],
                ['label' => 'Blocked by Robots', 'value' => number_format($blocked)],
                ['label' => 'Duplicate Descriptions', 'value' => number_format($duplicateDescs)],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 {{ $card['color'] ?? '' }} mt-1">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">SEO Score Trend (14 Days)</h2>
            <div id="scoreTrendChart" class="h-64"></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Content Growth (14 Days)</h2>
            <div id="contentGrowthChart" class="h-64"></div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Top Ranking Content</h2>
        @if ($topContent->count())
            <div class="space-y-2">
                @foreach ($topContent as $meta)
                    <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <span class="text-sm font-bold text-gray-900 dark:text-gray-100 w-12">{{ $meta->score }}</span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $meta->title ?: 'Untitled' }}</p>
                            <p class="text-xs text-gray-400">{{ class_basename($meta->seoable_type) }} #{{ $meta->seoable_id }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 text-center py-6">No SEO metas scored yet. Edit content and use the SEO panel.</p>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') return;
            new ApexCharts(document.querySelector('#scoreTrendChart'), {
                chart: { type: 'line', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                series: [{ name: 'Avg Score', data: @json($scoreTrend->values()) }],
                xaxis: { categories: @json($scoreTrend->keys()), labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                yaxis: { max: 100, labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                stroke: { curve: 'smooth', width: 2 }, colors: ['#6366f1'],
                grid: { borderColor: '#374151', strokeDashArray: 4 }, dataLabels: { enabled: false }, tooltip: { theme: 'dark' },
            }).render();
            new ApexCharts(document.querySelector('#contentGrowthChart'), {
                chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                series: [{ name: 'New Content', data: @json($contentGrowth->values()) }],
                xaxis: { categories: @json($contentGrowth->keys()), labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                colors: ['#10b981'], grid: { borderColor: '#374151', strokeDashArray: 4 }, dataLabels: { enabled: false }, tooltip: { theme: 'dark' },
            }).render();
        });
    </script>
    @endpush
</div>
