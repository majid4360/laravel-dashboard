<div>
    <div
        x-data="{ dragging: false }"
        x-on:dragover.prevent="dragging = true"
        x-on:dragleave.prevent="dragging = false"
        x-on:drop.prevent="
            dragging = false;
            let files = $event.dataTransfer.files;
            let dt = new DataTransfer();
            for (let f of files) {
                if (f.type.startsWith('image/')) {
                    dt.items.add(f);
                }
            }
            $refs.pickerInput.files = dt.files;
            $refs.pickerInput.dispatchEvent(new Event('change', { bubbles: true }));
        "
        class="mb-6"
    >
        <div
            x-show="dragging"
            class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none"
            style="display: none;"
        >
            Drop images here
        </div>

        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.pickerInput.click()">
            <svg class="mx-auto w-8 h-8 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                <span class="font-medium text-indigo-600 dark:text-indigo-400">Browse files</span> or drag & drop
            </p>
            <input x-ref="pickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="newUploads">
        </div>
    </div>

    @if ($newUploads)
        <div class="mb-4 flex flex-wrap gap-2 items-center">
            @foreach ($newUploads as $upload)
                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border border-gray-200 dark:border-gray-700">
            @endforeach
            <button wire:click="upload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                <span wire:loading.remove>Upload</span>
                <span wire:loading>Uploading...</span>
            </button>
        </div>
    @endif

    @if ($images->count())
        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
            @foreach ($images as $image)
                <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                    <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 transition-all {{ $selected === $image->path ? 'border-indigo-500 ring-2 ring-indigo-300' : 'border-gray-200 dark:border-gray-700 group-hover:border-indigo-300' }}">
                    <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 rounded-lg transition-colors"></div>
                </button>
            @endforeach
        </div>
        <div class="mt-4">
            {{ $images->links(data: ['scrollTo' => false]) }}
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No images yet. Upload some above.</p>
    @endif

    @if ($selected)
        <div class="mt-4 flex justify-end border-t border-gray-200 dark:border-gray-700 pt-4">
            <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('image-selected', { detail: { path: '{{ $selected }}' } }))" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Confirm Selection</button>
        </div>
    @endif
</div>
