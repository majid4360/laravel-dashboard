<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">All Stories</h3>
        @if (!$editing)
            <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">+ Add Story</button>
        @endif
    </div>

    @if ($editing)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">{{ $editing->exists ? 'Edit Story' : 'New Story' }}</h3>
            <form wire:submit="save" class="space-y-5 max-w-lg">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                    <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <textarea wire:model="description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link (optional)</label>
                    <input type="text" wire:model="link" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Image</label>
                    <div class="flex items-start gap-4">
                        @if ($image)
                            <div class="relative">
                                <img src="{{ Storage::url($image) }}" class="w-20 h-28 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                <button type="button" wire:click="$set('image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                            </div>
                        @endif
                        <button type="button" wire:click="$set('pickerTarget', 'story')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Upload Image</button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="show_on_desktop" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600"> Show on Desktop
                    </label>
                    <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="show_on_mobile" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600"> Show on Mobile
                    </label>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">{{ $editing->exists ? 'Save' : 'Create' }}</button>
                    <button type="button" wire:click="cancel" class="px-5 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3 w-10">#</th>
                    <th class="px-6 py-3">Image</th>
                    <th class="px-6 py-3">Name</th>
                    <th class="px-6 py-3">Desktop</th>
                    <th class="px-6 py-3">Mobile</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($stories as $story)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-4 text-xs text-gray-400">{{ $story->sort_order }}</td>
                        <td class="px-6 py-3">
                            @if ($story->image)
                                <div class="w-10 h-14 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                                    <img src="{{ Storage::url($story->image) }}" class="w-full h-full object-cover">
                                </div>
                            @else
                                <div class="w-10 h-14 bg-gray-100 dark:bg-gray-800 rounded-lg border border-dashed border-gray-300 dark:border-gray-600 flex items-center justify-center text-gray-400 text-xs">No img</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $story->name }}</td>
                        <td class="px-6 py-4 text-sm">{!! $story->show_on_desktop ? '<span class="text-green-600">&#10003;</span>' : '<span class="text-red-400">&#10007;</span>' !!}</td>
                        <td class="px-6 py-4 text-sm">{!! $story->show_on_mobile ? '<span class="text-green-600">&#10003;</span>' : '<span class="text-red-400">&#10007;</span>' !!}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $story->status === 'active' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300' }}">{{ ucfirst($story->status) }}</span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-1 whitespace-nowrap">
                            <button wire:click="moveUp({{ $story->id }})" class="text-gray-400 hover:text-gray-600" title="Move up">&uarr;</button>
                            <button wire:click="moveDown({{ $story->id }})" class="text-gray-400 hover:text-gray-600" title="Move down">&darr;</button>
                            <button wire:click="edit({{ $story->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Edit</button>
                            <button wire:click="delete({{ $story->id }})" class="text-red-600 hover:text-red-800" onclick="return confirm('Delete this story?')">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">No stories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $stories->links(data: ['scrollTo' => false]) }}</div>

    {{-- Image Picker Modal --}}
    @if ($pickerTarget)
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
                            $refs.storyPickerInput.files = dt.files;
                            $refs.storyPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.storyPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="storyPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>
                    @if ($pickerNewUploads)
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
    @endif
</div>
