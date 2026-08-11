@foreach ($items as $child)
    <li class="pl-4 py-0.5">
        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $child->title }}</span>
        @if ($child->children && count($child->children))
            <ul class="mt-0.5">
                @include('livewire.admin.menu-preview-children', ['items' => $child->children])
            </ul>
        @endif
    </li>
@endforeach