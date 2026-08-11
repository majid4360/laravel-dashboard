<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Scheduled Cache Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Configure automatic cache cleanup.</p>
        </div>
        <x-cache-guide section="schedule" />
        <livewire:admin.cache.cache-schedule />
    </div>
</x-app-layout>
