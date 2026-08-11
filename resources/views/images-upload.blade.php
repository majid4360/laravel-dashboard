<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Image Library</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Upload and manage your images.</p>
        </div>

        <livewire:admin.image-upload />

        <livewire:admin.image-gallery />
    </div>
</x-app-layout>
