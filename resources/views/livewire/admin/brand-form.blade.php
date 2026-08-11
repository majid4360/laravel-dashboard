<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <form wire:submit="save" class="max-w-2xl">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $brand ? 'Edit Brand' : 'Add Brand' }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                    <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug</label>
                    <input type="text" wire:model="slug" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500">
                    @error('slug') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Parent Brand</label>
                <select wire:model="parent_id" class="w-full px-3 py-2 pr-8 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">No parent (top level)</option>
                    @foreach ($brands as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}{{ $b->parent ? ' (' . $b->parent->name . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                <textarea wire:model="description" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Logo</label>
                <div class="flex items-start gap-4">
                    @if ($logo)
                        <div class="relative">
                            <img src="{{ Storage::url($logo) }}" class="w-20 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                            <button type="button" wire:click="$set('logo', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs hover:bg-red-600">&times;</button>
                        </div>
                    @endif
                    <button type="button" wire:click="$set('pickerTarget', 'logo')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800">Choose from Library</button>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" wire:model="is_visible" id="is_visible" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                <label for="is_visible" class="text-sm text-gray-700 dark:text-gray-300">Visible (show in product filters)</label>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors">Save</button>
                <a href="{{ route('brands') }}" wire:navigate class="px-5 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">Cancel</a>
            </div>
        </div>
    </form>

    {{-- Image Picker Modal --}}
    @if ($pickerTarget)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Logo</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-6">
                    <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false;
                            let dt = new DataTransfer();
                            for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                            $refs.brandPickerInput.files = dt.files;
                            $refs.brandPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.brandPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400"><span class="font-medium text-indigo-600 dark:text-indigo-400">Browse files</span> or drag & drop</p>
                            <input x-ref="brandPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>

                    @if ($pickerNewUploads)
                        <div class="mb-4 flex flex-wrap gap-2 items-center">
                            @foreach ($pickerNewUploads as $upload)
                                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border border-gray-200 dark:border-gray-700">
                            @endforeach
                            <button wire:click="pickerUpload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                                <span wire:loading.remove>Upload & Select</span>
                                <span wire:loading>Uploading...</span>
                            </button>
                        </div>
                    @endif

                    @if ($pickerImages->count())
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            @foreach ($pickerImages as $image)
                                <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                                    <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700 group-hover:border-indigo-400 transition-colors">
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-8">No images yet. Upload some above.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
