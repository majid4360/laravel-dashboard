<x-app-layout>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Categories</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage product categories.</p>
            </div>
            <a href="{{ route('categories.create') }}" wire:navigate class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">Add Category</a>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden p-6">
            <livewire:admin.category-list />
        </div>
    </div>
</x-app-layout>
