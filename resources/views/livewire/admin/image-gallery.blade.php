<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        @if ($images->count())
            {{-- Bulk actions --}}
            @if (count($selected))
                <div class="mb-4 flex items-center justify-between bg-indigo-50 dark:bg-indigo-900/20 rounded-lg px-4 py-2">
                    <span class="text-sm text-indigo-700 dark:text-indigo-300">{{ count($selected) }} selected</span>
                    <button wire:click="deleteSelected" wire:confirm="Delete selected images?" class="px-3 py-1.5 bg-red-600 text-white text-xs font-medium rounded-lg hover:bg-red-700">Delete Selected</button>
                </div>
            @endif

            <div class="flex items-center gap-2 mb-3">
                <input type="checkbox" wire:change="selectAll()" {{ count($selected) === $images->count() ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600">
                <span class="text-xs text-gray-500">Select all on page</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach ($images as $image)
                    <div class="relative group bg-gray-50 dark:bg-gray-800 rounded-lg border {{ in_array($image->id, $selected) ? 'border-indigo-500 dark:border-indigo-400 ring-2 ring-indigo-200 dark:ring-indigo-600/30' : 'border-gray-200 dark:border-gray-700' }} overflow-hidden transition-all">
                        <div class="absolute top-2 left-2 z-10">
                            <input type="checkbox" wire:click="toggleSelect({{ $image->id }})" {{ in_array($image->id, $selected) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm">
                        </div>
                        <button wire:click="viewImage({{ $image->id }})" class="block w-full text-left">
                            <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" alt="{{ $image->alt_text ?? $image->original_name }}" class="w-full h-28 object-cover" loading="lazy">
                        </button>
                        <div class="p-2">
                            <p class="text-xs text-gray-600 dark:text-gray-400 truncate">{{ $image->original_name }}</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ number_format($image->size / 1024, 1) }} KB</p>
                        </div>
                        <div class="absolute inset-0 bg-black/50 flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button wire:click="viewImage({{ $image->id }})" class="px-2 py-1 bg-white text-gray-800 text-xs rounded hover:bg-gray-100">View</button>
                            <button wire:click="confirmDelete({{ $image->id }})" class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">Delete</button>
                        </div>

                        @if ($confirmingDelete === $image->id)
                            <div class="absolute inset-0 bg-gray-900/80 flex flex-col items-center justify-center gap-2 p-3">
                                <p class="text-white text-xs text-center">Delete this image?</p>
                                <div class="flex gap-2">
                                    <button wire:click="delete({{ $image->id }})" class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">Yes</button>
                                    <button wire:click="cancelDelete" class="px-2 py-1 bg-gray-600 text-white text-xs rounded hover:bg-gray-700">No</button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $images->links(data: ['scrollTo' => false]) }}
            </div>
        @else
            <div class="text-center py-12">
                <svg class="mx-auto w-12 h-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">No images uploaded yet.</p>
                <a href="{{ route('images') }}" wire:navigate class="mt-2 inline-block text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">Upload images</a>
            </div>
        @endif
    </div>

    @if ($previewImage)
        <div
            x-data
            x-init="document.body.classList.add('overflow-hidden')"
            @click.away="$wire.closePreview()"
            @keydown.escape.window="$wire.closePreview()"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4"
            wire:key="preview-{{ $previewImage->id }}"
        >
            <button wire:click="closePreview" class="absolute top-4 right-4 z-10 w-8 h-8 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center text-white transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="max-h-full max-w-full flex flex-col items-center" @click.away="$wire.closePreview()">
                <img src="{{ Storage::url($previewImage->path) }}" alt="{{ $previewImage->original_name }}" class="max-h-[80vh] max-w-full rounded-lg shadow-2xl object-contain">

                <div class="mt-4 flex items-center gap-4 text-sm text-white/80">
                    <span>{{ $previewImage->original_name }}</span>
                    <span>&middot;</span>
                    <span>{{ number_format($previewImage->size / 1024, 1) }} KB</span>
                    <span>&middot;</span>
                    <a href="{{ Storage::url($previewImage->path) }}" download class="text-indigo-400 hover:text-indigo-300 underline">Download</a>
                </div>

                <div class="mt-3 flex gap-3">
                    @if ($previewImage->smallUrl())
                        <a href="{{ $previewImage->smallUrl() }}" target="_blank" class="text-xs text-white/60 hover:text-white">Small</a>
                    @endif
                    @if ($previewImage->mediumUrl())
                        <a href="{{ $previewImage->mediumUrl() }}" target="_blank" class="text-xs text-white/60 hover:text-white">Medium</a>
                    @endif
                    @if ($previewImage->largeUrl())
                        <a href="{{ $previewImage->largeUrl() }}" target="_blank" class="text-xs text-white/60 hover:text-white">Large</a>
                    @endif
                    <span class="text-xs text-white/40">Original</span>
                </div>
            </div>
        </div>
    @endif
</div>
