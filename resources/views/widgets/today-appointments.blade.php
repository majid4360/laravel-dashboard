@php
    $appointments = \App\Models\Appointment::whereDate('starts_at', now()->toDateString())->whereNotIn('status', ['cancelled', 'no_show'])->with('service')->orderBy('starts_at')->take(6)->get();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Today's Appointments</h3>
        <a href="{{ route('appointments') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
    </div>
    @forelse ($appointments as $a)
        <div class="flex items-center gap-3 py-2 text-sm border-b border-gray-100 dark:border-gray-800 last:border-0">
            <div class="text-xs text-gray-500 w-14 shrink-0">{{ $a->starts_at->format('H:i') }}</div>
            <div class="flex-1 min-w-0">
                <div class="font-medium text-gray-800 dark:text-white/90 truncate">{{ $a->service?->name ?? 'Appointment' }}</div>
            </div>
            <span class="text-xs px-2 py-0.5 rounded {{ $a->status === 'confirmed' ? 'bg-green-100 text-green-700' : ($a->status === 'completed' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600') }} capitalize">{{ $a->status }}</span>
        </div>
    @empty
        <p class="text-sm text-gray-500">No appointments today.</p>
    @endforelse
</div>
