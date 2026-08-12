<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit Brand</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Update brand details.</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2">
                <livewire:admin.brand-form :id="request()->route('id')" />
            </div>
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 p-5">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">Existing Brands</h2>
                <livewire:admin.brand-list />
            </div>
        </div>
    </div>
</x-app-layout>
