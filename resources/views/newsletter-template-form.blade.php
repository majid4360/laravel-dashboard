<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                {{ isset($id) ? 'Edit Template' : 'New Template' }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Design a reusable email template.</p>
        </div>
        <livewire:admin.newsletter-template-editor :id="$id ?? null" />
    </div>
</x-app-layout>