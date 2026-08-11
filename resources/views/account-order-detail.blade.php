<x-app-layout>
    <div class="max-w-4xl mx-auto py-10 px-4">
        <livewire:account-order-detail :order-number="request()->route('order')" />
    </div>
</x-app-layout>
