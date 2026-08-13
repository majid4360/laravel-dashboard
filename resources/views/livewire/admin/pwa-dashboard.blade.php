<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('pwa.analytics') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            Analytics
        </a>
        <a href="{{ route('pwa.settings') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
            <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.427 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.427 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.427-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            Settings
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-7 gap-4">
        @php
            $cards = [
                ['label' => 'Total Installations', 'value' => number_format($totalInstallations), 'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4'],
                ['label' => 'Active Installations', 'value' => number_format($activeInstallations), 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                ['label' => 'Install Rate', 'value' => $installRate . '%', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                ['label' => 'Daily Active Users', 'value' => number_format($dau), 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0'],
                ['label' => 'Offline Sessions', 'value' => number_format($offlineSessions), 'icon' => 'M4 7v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7M4 7c0 1.657 3.582 3 8 3s8-1.343 8-3M4 7c0-1.657 3.582-3 8-3s8 1.343 8 3'],
                ['label' => 'Cached Assets', 'value' => number_format($cachedAssets), 'icon' => 'M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L17.414 8A2 2 0 0118 9.414V20a2 2 0 01-2 2H6a2 2 0 01-2-2V4z'],
                ['label' => 'Update Success', 'value' => number_format($updateSuccess), 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Install Growth (30 Days)</h2>
            <div id="installGrowthChart" class="h-64"></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Daily Usage (14 Days)</h2>
            <div id="dailyUsageChart" class="h-64"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Device Types</h2>
            <div id="deviceChart" class="h-56"></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Operating Systems</h2>
            <div id="osChart" class="h-56"></div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Returning Users (7 Days)</h2>
            @if ($returning->count())
                <p class="text-4xl font-bold text-gray-900 dark:text-gray-100">{{ $returning->count() }}</p>
                <p class="text-sm text-gray-500 mt-1">devices returned in the last 7 days</p>
            @else
                <p class="text-sm text-gray-500">No returning users tracked yet.</p>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') return;
            var installGrowth = @json($installGrowth->values());
            var installLabels = @json($installGrowth->keys());
            new ApexCharts(document.querySelector('#installGrowthChart'), {
                chart: { type: 'area', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                series: [{ name: 'Installs', data: installGrowth }],
                xaxis: { categories: installLabels, labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                yaxis: { labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                stroke: { curve: 'smooth', width: 2 }, colors: ['#6366f1'],
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0 } },
                grid: { borderColor: '#374151', strokeDashArray: 4 }, dataLabels: { enabled: false }, tooltip: { theme: 'dark' },
            }).render();

            var dailyUsage = @json($dailyUsage->values());
            var dailyLabels = @json($dailyUsage->keys());
            new ApexCharts(document.querySelector('#dailyUsageChart'), {
                chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                series: [{ name: 'Events', data: dailyUsage }],
                xaxis: { categories: dailyLabels, labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                yaxis: { labels: { style: { colors: '#9ca3af', fontSize: '11px' } } },
                colors: ['#10b981'], grid: { borderColor: '#374151', strokeDashArray: 4 }, dataLabels: { enabled: false }, tooltip: { theme: 'dark' },
            }).render();

            new ApexCharts(document.querySelector('#deviceChart'), {
                chart: { type: 'donut', fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                labels: @json($devices->pluck('device_type')),
                series: @json($devices->pluck('c')),
                colors: ['#6366f1', '#10b981', '#f59e0b'], legend: { position: 'bottom' }, tooltip: { theme: 'dark' },
            }).render();

            new ApexCharts(document.querySelector('#osChart'), {
                chart: { type: 'pie', fontFamily: 'Figtree, sans-serif', foreColor: '#9ca3af' },
                labels: @json($os->pluck('os')),
                series: @json($os->pluck('c')),
                legend: { position: 'bottom' }, tooltip: { theme: 'dark' },
            }).render();
        });
    </script>
    @endpush
</div>
