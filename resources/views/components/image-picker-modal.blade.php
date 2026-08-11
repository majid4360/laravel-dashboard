@php $refName = $refName ?? 'pickerInput'; @endphp
<div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Image</h3>
            <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <div class="flex-1 overflow-y-auto p-6">
            <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                x-on:drop.prevent="
                    dragging = false; let dt = new DataTransfer();
                    for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                    $refs.{{ $refName }}.files = dt.files;
                    $refs.{{ $refName }}.dispatchEvent(new Event('change', { bubbles: true }));
                " class="mb-6">
                <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.{{ $refName }}.click()">
                    <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                    <input x-ref="{{ $refName }}" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                </div>
            </div>
            @if (!empty($pickerNewUploads))
                <div class="mb-4 flex flex-wrap gap-2 items-center">
                    @foreach ($pickerNewUploads as $upload)
                        <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border">
                    @endforeach
                    <button wire:click="pickerUpload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50"><span wire:loading.remove>Upload & Select</span><span wire:loading>Uploading...</span></button>
                </div>
            @endif
            @if ($pickerImages->count())
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                    @foreach ($pickerImages as $image)
                        <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                            <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700 group-hover:border-indigo-400">
                        </button>
                    @endforeach
                </div>
                <div class="mt-4">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
            @else
                <p class="text-sm text-gray-500 text-center py-8">No images yet.</p>
            @endif
        </div>
    </div>
</div>
