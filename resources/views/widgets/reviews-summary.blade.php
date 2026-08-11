@php
    $total = \App\Models\Review::count();
    $pending = \App\Models\Review::where('status', 'pending')->count();
    $approved = \App\Models\Review::where('status', 'approved')->count();
    $avg = \App\Models\Review::where('status', 'approved')->avg('rating') ?? 0;
    $dist = \App\Models\Review::where('status', 'approved')->selectRaw('rating, COUNT(*) as count')->groupBy('rating')->pluck('count', 'rating');
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Reviews</h3>
    <div class="flex items-center gap-4 mb-3">
        <div class="text-center">
            <div class="text-2xl font-bold text-gray-800 dark:text-white/90">{{ round($avg, 1) }}</div>
            <div class="text-xs text-gray-500">/ 5 avg</div>
        </div>
        <div class="text-sm space-y-1">
            <div>{{ $approved }} approved</div>
            <div class="text-amber-600">{{ $pending }} pending</div>
        </div>
    </div>
    <div class="space-y-1">
        @foreach (range(5, 1) as $star)
            @php $count = $dist[$star] ?? 0; $pct = $total ? round($count / $total * 100) : 0; @endphp
            <div class="flex items-center gap-2 text-xs">
                <span class="w-4">{{ $star }}★</span>
                <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full"><div class="h-full bg-yellow-400 rounded-full" style="width:{{ $pct }}%"></div></div>
                <span class="w-8 text-right text-gray-500">{{ $count }}</span>
            </div>
        @endforeach
    </div>
</div>
