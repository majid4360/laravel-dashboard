@php
    $upcoming = \App\Models\Appointment::where('starts_at', '>=', now())->whereNotIn('status', ['cancelled', 'no_show'])->with('service')->orderBy('starts_at')->take(10)->get();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">Upcoming Events</h3>
    @forelse ($upcoming as $appt)
        <div class="flex items-center gap-3 py-2 text-sm border-b border-gray-100 dark:border-gray-800 last:border-0">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center text-lg shrink-0" style="background: {{ $appt->service?->color ?? '#6b7280' }}20;">
                {{ $appt->service?->icon ?? '📅' }}
            </div>
            <div class="min-w-0">
                <div class="font-medium text-gray-800 dark:text-white/90 truncate">{{ $appt->service?->name ?? 'Appointment' }}</div>
                <div class="text-xs text-gray-500">{{ $appt->starts_at->format('M d, Y H:i') }}</div>
            </div>
            <span class="ml-auto text-xs px-2 py-0.5 rounded-full {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-700' : ($appt->status === 'completed' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600') }} capitalize">{{ $appt->status }}</span>
        </div>
    @empty
        <p class="text-sm text-gray-500">No upcoming events.</p>
    @endforelse
</div>
