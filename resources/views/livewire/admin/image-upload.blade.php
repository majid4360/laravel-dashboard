<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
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
                $refs.fileInput.files = dt.files;
                $refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            "
            class="relative"
        >
            <div
                x-show="dragging"
                class="absolute inset-0 z-10 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-xl flex items-center justify-center pointer-events-none"
            >
                <p class="text-lg font-semibold text-indigo-600 dark:text-indigo-400">Drop images here</p>
            </div>

            <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-8 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.fileInput.click()">
                <svg class="mx-auto w-12 h-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                    <span class="font-medium text-indigo-600 dark:text-indigo-400">Click to upload</span> or drag and drop
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-500">PNG, JPG, WebP up to 10MB each</p>
                <input x-ref="fileInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="uploads">
            </div>
        </div>

        @if ($uploads)
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach ($uploads as $index => $upload)
                    <div class="relative group">
                        <img src="{{ $upload->temporaryUrl() }}" class="w-full h-24 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                        <button type="button" wire:click="removeUpload({{ $index }})" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full flex items-center justify-center text-xs hover:bg-red-600 opacity-0 group-hover:opacity-100 transition-opacity">&times;</button>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex justify-end">
                <button wire:click="save" wire:loading.attr="disabled" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors disabled:opacity-50">
                    <span wire:loading.remove>Upload {{ count($uploads) }} Image(s)</span>
                    <span wire:loading>Processing...</span>
                </button>
            </div>
        @endif
    </div>
</div>
