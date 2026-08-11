<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Logs</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">History of cache operations.</p>
        </div>
        <x-cache-guide section="logs" />
        <livewire:admin.cache.cache-logs />
    </div>
</x-app-layout>
