<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Warming</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Rebuild important caches to keep first requests fast.</p>
        </div>
        <x-cache-guide section="warming" />
        <livewire:admin.cache.cache-warming />
    </div>
</x-app-layout>
