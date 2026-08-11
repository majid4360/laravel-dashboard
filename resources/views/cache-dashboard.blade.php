<x-app-layout>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Dashboard</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Live overview of application caching.</p>
            </div>
            <a href="{{ route('cache.explorer') }}" wire:navigate class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">Explore entries →</a>
        </div>
        <x-cache-guide section="dashboard" />
        <livewire:admin.cache.cache-dashboard />
    </div>
</x-app-layout>
