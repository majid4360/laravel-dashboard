@php
    $dbSize = @filesize(database_path('database.sqlite')) ?: 0;
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">System Health</h3>
    <div class="space-y-2 text-sm">
        <div class="flex justify-between"><span class="text-gray-500">PHP</span><span class="font-medium">{{ PHP_VERSION }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Laravel</span><span class="font-medium">{{ app()->version() }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Cache</span><span class="font-medium">{{ strtoupper(config('cache.default')) }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Queue</span><span class="font-medium">{{ strtoupper(config('queue.default')) }}</span></div>
        <div class="flex justify-between"><span class="text-gray-500">DB size</span><span class="font-medium">{{ number_format($dbSize / 1024 / 1024, 1) }} MB</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Disk free</span><span class="font-medium">{{ number_format(@disk_free_space(storage_path()) / 1024 / 1024 / 1024, 1) }} GB</span></div>
    </div>
</div>
