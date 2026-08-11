<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Users</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage all registered users.</p>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <livewire:admin.recent-users />
        </div>
    </div>
</x-app-layout>
