<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Smart Cache Rules</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Automatically invalidate caches when data changes.</p>
        </div>
        <x-cache-guide section="rules" />
        <livewire:admin.cache.cache-smart-rules />
    </div>
</x-app-layout>
