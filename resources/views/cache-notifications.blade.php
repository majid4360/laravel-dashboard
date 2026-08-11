<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Notifications</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Alerts when cache thresholds are crossed.</p>
        </div>
        <x-cache-guide section="notifications" />
        <livewire:admin.cache.cache-notifications />
    </div>
</x-app-layout>
