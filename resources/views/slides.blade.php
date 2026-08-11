<x-app-layout>
    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('sliders') }}" wire:navigate class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">&larr; Back to Sliders</a>
            <span class="text-gray-300 dark:text-gray-600">|</span>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $slider->name }}</h1>
                @if ($slider->description)
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $slider->description }}</p>
                @endif
            </div>
        </div>
        <livewire:admin.slide-manager :sliderId="request()->route('id')" />
    </div>
</x-app-layout>
