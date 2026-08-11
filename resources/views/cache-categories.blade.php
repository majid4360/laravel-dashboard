<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cache Categories</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Clear or refresh individual cache groups instead of everything.</p>
        </div>
        <x-cache-guide section="categories" />
        <livewire:admin.cache.cache-categories />
    </div>
</x-app-layout>
