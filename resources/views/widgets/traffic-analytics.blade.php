@php
    $visits = \App\Models\PwaUsage::where('event', 'visit')->count();
    $unique = \App\Models\PwaUsage::where('event', 'visit')->distinct('installation_id')->count('installation_id');
    $devices = \App\Models\PwaUsage::where('event', 'visit')->selectRaw("COALESCE(NULLIF(device_type,''),'unknown') as d, COUNT(*) as c")->groupBy('d')->orderByDesc('c')->get();
    $topPaths = \App\Models\PwaUsage::where('event', 'visit')->selectRaw("path, COUNT(*) as c")->where('path','!=','')->groupBy('path')->orderByDesc('c')->take(5)->get();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Traffic & Analytics</h3>
    <div class="grid grid-cols-2 gap-3 text-sm mb-3">
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Visitors</div><div class="font-bold text-gray-800 dark:text-white/90">{{ number_format($unique) }}</div></div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Pageviews</div><div class="font-bold text-gray-800 dark:text-white/90">{{ number_format($visits) }}</div></div>
    </div>
    <div class="space-y-1 text-xs mb-3">
        @foreach ($devices as $d)
            <div class="flex justify-between"><span class="capitalize">{{ $d->d }}</span><span>{{ $d->c }} views</span></div>
        @endforeach
    </div>
    <div class="text-xs text-gray-500 font-semibold uppercase mb-1">Top pages</div>
    @foreach ($topPaths as $p)
        <div class="flex justify-between py-1 text-xs border-b border-gray-100 dark:border-gray-800 last:border-0"><span class="truncate text-gray-700 dark:text-gray-300">{{ $p->path }}</span><span class="text-gray-500">{{ $p->c }}</span></div>
    @endforeach
</div>
