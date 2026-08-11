<x-app-layout>
    <div class="max-w-3xl mx-auto py-10 px-4">
        <livewire:order-confirmation :order-number="request()->route('order')" />
    </div>
</x-app-layout>
