@php
    $icon = $icon ?? null;
    $isUrl = false;
    $isPath = false;
    if ($icon) {
        $trimmed = trim($icon);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'data:') || str_contains($trimmed, '://') || str_contains($trimmed, '/')) {
            $isUrl = true;
        } elseif (preg_match('/^[MLHVCSQTAZmlhvcsqtaz][0-9A-Za-z .,\-]*$/', $trimmed) && preg_match('/[0-9]/', $trimmed)) {
            $isPath = true;
        }
    }
@endphp
@if ($icon)
    @if ($isUrl)
        <img src="{{ $icon }}" alt="" class="w-4 h-4 object-contain flex-shrink-0">
    @elseif ($isPath)
        <svg class="w-4 h-4 flex-shrink-0 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
        </svg>
    @else
        <span class="text-sm leading-none">{{ $icon }}</span>
    @endif
@endif
