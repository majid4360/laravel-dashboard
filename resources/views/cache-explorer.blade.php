<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Explorer</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Inspect individual cache entries.</p>
        </div>
        <x-cache-guide section="explorer" />
        <livewire:admin.cache.cache-explorer />
    </div>
</x-app-layout>
