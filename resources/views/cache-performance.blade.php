<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Performance</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Response times, memory and key usage.</p>
        </div>
        <x-cache-guide section="performance" />
        <livewire:admin.cache.cache-performance />
    </div>
</x-app-layout>
