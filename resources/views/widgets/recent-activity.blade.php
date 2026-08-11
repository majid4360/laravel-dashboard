@php
    $activities = \App\Models\UserActivity::with('user')->latest()->take(12)->get();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Recent Activity</h3>
    <div class="space-y-2 max-h-[320px] overflow-y-auto">
        @forelse ($activities as $act)
            <div class="flex items-start gap-3 text-sm">
                <div class="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 flex items-center justify-center text-xs font-bold shrink-0">{{ substr($act->user?->name ?? 'S', 0, 1) }}</div>
                <div class="min-w-0">
                    <div class="text-gray-700 dark:text-gray-300"><span class="font-medium">{{ $act->user?->name ?? 'System' }}</span> {{ $act->description }}</div>
                    <div class="text-xs text-gray-400">{{ $act->created_at->diffForHumans() }}</div>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">No recent activity.</p>
        @endforelse
    </div>
</div>
