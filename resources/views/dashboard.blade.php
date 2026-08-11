@php
    $layout = \App\Models\DashboardLayout::where('user_id', auth()->id())->first();
    $widgets = $layout && is_array($layout->widgets) ? collect($layout->widgets)->where('visible', true)->sortBy('position')->pluck('id')->toArray() : array_keys(\App\Support\WidgetRegistry::WIDGETS);
    $fullWidth = ['revenue', 'pending', 'traffic'];
@endphp

<x-app-layout>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Dashboard</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Welcome back, {{ auth()->user()->name }}!</p>
            </div>
        </div>

        {{-- Full-width widgets --}}
        @foreach ($widgets as $id)
            @if (in_array($id, $fullWidth))
                @php $def = \App\Support\WidgetRegistry::get($id); @endphp
                @if ($def)
                    <div class="mb-4">@include($def['component'])</div>
                @endif
            @endif
        @endforeach

        {{-- Masonry column layout for remaining widgets --}}
        <div class="columns-1 sm:columns-2 xl:columns-3 gap-4">
            @foreach ($widgets as $id)
                @if (!in_array($id, $fullWidth))
                    @php $def = \App\Support\WidgetRegistry::get($id); @endphp
                    @if ($def)
                        <div class="mb-4 break-inside-avoid">
                            @include($def['component'])
                        </div>
                    @endif
                @endif
            @endforeach
        </div>

        <livewire:admin.dashboard-customizer />
    </div>
</x-app-layout>
