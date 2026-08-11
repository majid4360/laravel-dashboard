<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ request()->route('id') ? 'Edit' : 'Add' }} Service Category</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Create or update a service category.</p>
        </div>
        <livewire:admin.service-category-form :id="request()->route('id')" />
    </div>
</x-app-layout>
