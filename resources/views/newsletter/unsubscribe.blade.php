<x-guest-layout>
    <div class="max-w-lg mx-auto py-12 px-4">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Unsubscribe</h1>
        </div>
        <livewire:newsletter.unsubscribe-page :token="$token" />
    </div>
</x-guest-layout>