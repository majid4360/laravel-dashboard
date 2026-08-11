@php
    $svc = app(\App\Services\Reports\ReportsService::class);
    $period = $svc->period('this_month');
    $o = $svc->overview($period);
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Revenue Overview</h3>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
            <div class="text-xs text-gray-500">Gross Revenue</div>
            <div class="text-lg font-bold text-gray-800 dark:text-white/90">${{ number_format($o['revenue'], 0) }}</div>
            @if ($o['revenue_pct'] !== null)<span class="text-xs {{ $o['revenue_pct'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $o['revenue_pct'] >= 0 ? '↑' : '↓' }} {{ abs($o['revenue_pct']) }}%</span>@endif
        </div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
            <div class="text-xs text-gray-500">Net Revenue</div>
            <div class="text-lg font-bold text-gray-800 dark:text-white/90">${{ number_format($o['net'], 0) }}</div>
        </div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
            <div class="text-xs text-gray-500">Refunds</div>
            <div class="text-lg font-bold text-red-600">${{ number_format($o['refunds'], 0) }}</div>
        </div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
            <div class="text-xs text-gray-500">Discounts</div>
            <div class="text-lg font-bold text-orange-600">${{ number_format($o['discount'], 0) }}</div>
        </div>
    </div>
    <a href="{{ route('reports') }}" class="block mt-3 text-xs text-indigo-600 hover:underline">View full reports →</a>
</div>
