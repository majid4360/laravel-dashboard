<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add Appointment Service</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Create a service for appointment scheduling.</p>
        </div>
        <livewire:admin.appointment-service-add :from="request()->query('from')" />
    </div>
</x-app-layout>
