<div class="space-y-6">
    {{-- Metric cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
        @php
            $cards = [
                ['label' => 'Total Subscribers', 'value' => number_format($totalSubscribers), 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['label' => 'Active Subscribers', 'value' => number_format($activeSubscribers), 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                ['label' => 'Sent Today', 'value' => number_format($sentToday), 'icon' => 'M12 19l9 2-9-18-9 18 9-2zm0 0v-8'],
                ['label' => 'Click Rate', 'value' => $clickRate . '%', 'icon' => 'M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5'],
                ['label' => 'Delivery Rate', 'value' => $deliveryRate . '%', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                ['label' => 'Pending Scheduled', 'value' => number_format($pendingScheduled), 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/></svg>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                </div>
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    @if ($failedRecipients > 0)
        <div class="p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-sm text-red-700 dark:text-red-300">
            <strong>{{ $failedRecipients }}</strong> failed delivery(ies). Check subscriber statuses and provider configuration.
        </div>
    @endif

    {{-- Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Subscriber Growth (30 Days)</h2>
            <div id="subGrowthChart" class="h-64"></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Notifications Sent (14 Days)</h2>
            <div id="notifActivityChart" class="h-64"></div>
        </div>
    </div>

    {{-- Top campaigns --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Most Successful Campaigns</h2>
        @if (count($top))
            <div class="space-y-3">
                @foreach ($top as $i => $n)
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-gray-400 w-6">{{ $i + 1 }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-1">
                                <p class="text-sm font-medium text-gray-800 dark:text-gray-200 truncate">{{ $n['title'] }}</p>
                                <span class="text-xs text-gray-500">{{ $n['clicked'] }} clicks · {{ $n['click_rate'] }}%</span>
                            </div>
                            <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, $n['click_rate']) }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 text-center py-8">No campaigns yet. Send your first notification!</p>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts !== 'undefined') {
                var growth = @json($growth->values());
                var growthLabels = @json($growth->keys());
                new ApexCharts(document.querySelector('#subGrowthChart'), {
                    chart: { type: 'area', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                    series: [{ name: 'Subscribers', data: growth }],
                    xaxis: { categories: growthLabels, labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                    stroke: { curve: 'smooth', width: 2 },
                    colors: ['#6366f1'],
                    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0 } },
                    grid: { borderColor: '#374151', strokeDashArray: 4 },
                    dataLabels: { enabled: false },
                    tooltip: { theme: 'dark' },
                }).render();

                var activity = @json($activity->values());
                var activityLabels = @json($activity->keys());
                new ApexCharts(document.querySelector('#notifActivityChart'), {
                    chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                    series: [{ name: 'Sent', data: activity }],
                    xaxis: { categories: activityLabels, labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                    colors: ['#10b981'],
                    grid: { borderColor: '#374151', strokeDashArray: 4 },
                    dataLabels: { enabled: false },
                    tooltip: { theme: 'dark' },
                }).render();
            }
        });
    </script>
    @endpush
</div>
