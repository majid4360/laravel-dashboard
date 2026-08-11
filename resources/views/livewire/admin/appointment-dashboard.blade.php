<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">Today's Appointments</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $today }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">Upcoming</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $upcoming }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">This Month</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $thisMonth }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">Cancelled</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $cancelled }}</p>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Popular Services</h3>
        <div class="space-y-3">
            @forelse ($popular as $svc)
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full" style="background-color: {{ $svc->color }}"></span>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $svc->name }}</span>
                    </div>
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ $svc->appointments_count }} bookings</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No services yet.</p>
            @endforelse
        </div>
    </div>
</div>
