<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Attributes</h3>
        @if ($editingId === null)
            <button type="button" wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Add Attribute</button>
        @endif
    </div>

    {{-- Form --}}
    @if ($editingId !== null)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'New Attribute' : 'Edit Attribute' }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                    <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    @error('name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug</label>
                    <input type="text" wire:model="slug" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                    <select wire:model="type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="select">Select</option>
                        <option value="text">Text</option>
                        <option value="color">Color</option>
                        <option value="image">Image</option>
                        <option value="button">Button / Label</option>
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="is_taxonomy" class="rounded border-gray-300 text-indigo-600"> Global attribute (taxonomy)</label>
                </div>
            </div>

            {{-- Terms --}}
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Values / Terms ({{ count($terms) }})</h4>
                    <button type="button" wire:click="addTerm" class="px-3 py-1.5 bg-emerald-600 text-white text-xs rounded-lg">+ Add Value</button>
                </div>
                @if (count($terms))
                    <div class="space-y-2">
                        @foreach ($terms as $index => $term)
                            <div class="flex items-center gap-2">
                                <div class="flex flex-col">
                                    <button type="button" wire:click="moveTermUp({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&uarr;</button>
                                    <button type="button" wire:click="moveTermDown({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&darr;</button>
                                </div>
                                <input type="text" wire:model="terms.{{ $index }}.name" placeholder="Value name (e.g. Red, Large)" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                @if ($type === 'color')
                                    <div class="flex items-center gap-1">
                                        <input type="color" wire:model="terms.{{ $index }}.color" class="w-10 h-9 border border-gray-300 dark:border-gray-600 rounded" title="Color">
                                        <input type="text" wire:model="terms.{{ $index }}.color" placeholder="#hex" class="w-24 px-2 py-2 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                @elseif ($type === 'image')
                                    <div class="flex items-center gap-1">
                                        @if ($term['image'])
                                            <img src="{{ Storage::url($term['image']) }}" class="w-9 h-9 object-cover rounded border">
                                        @endif
                                        <button type="button" wire:click="openTermImagePicker({{ $index }})" class="px-2 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs hover:bg-gray-50">Image</button>
                                        @if ($term['image'])
                                            <button type="button" wire:click="$set('terms.{{ $index }}.image', null)" class="text-red-500 text-xs">&times;</button>
                                        @endif
                                    </div>
                                @elseif ($type === 'button')
                                    <input type="text" wire:model="terms.{{ $index }}.label" placeholder="Label (e.g. NEW)" class="w-24 px-2 py-2 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    <input type="color" wire:model="terms.{{ $index }}.color" class="w-9 h-9 border border-gray-300 dark:border-gray-600 rounded" title="Button color">
                                @endif
                                <button type="button" wire:click="removeTerm({{ $index }})" class="text-red-500 hover:text-red-700 text-sm">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Values are colored differently depending on the selected Type (Color / Image / Button).</p>
                @else
                    <p class="text-sm text-gray-500 text-center py-3 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No values yet. Click "+ Add Value" to add terms.</p>
                @endif
            </div>

            <div class="flex gap-3">
                <button type="button" wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Attribute</button>
                <button type="button" wire:click="cancel" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Global</th>
                    <th class="px-4 py-3">Values</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($attributes as $attribute)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $attribute->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $attribute->slug }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 capitalize">{{ $attribute->type }}</span></td>
                        <td class="px-4 py-3 text-sm">{{ $attribute->is_taxonomy ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $attribute->terms_count }}</td>
                        <td class="px-4 py-3 text-right text-sm font-medium space-x-2">
                            <button type="button" wire:click="edit({{ $attribute->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                            <button type="button" wire:click="delete({{ $attribute->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No attributes yet. Click "+ Add Attribute" to create one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Term Image Picker --}}
    @if ($pickerTarget === 'term_image')
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-2xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Value Image</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-6">
                    <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false; let dt = new DataTransfer();
                            for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                            $refs.attrPickerInput.files = dt.files;
                            $refs.attrPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 cursor-pointer" @click="$refs.attrPickerInput.click()">
                            <p class="text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="attrPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>
                    @if ($pickerNewUploads)
                        <div class="mb-4 flex flex-wrap gap-2">
                            @foreach ($pickerNewUploads as $upload)
                                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border">
                            @endforeach
                            <button type="button" wire:click="pickerUpload" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg">Upload</button>
                        </div>
                    @endif
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                        @foreach ($pickerImages as $image)
                            <button type="button" wire:click="pickExistingImage('{{ $image->path }}')">
                                <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-16 object-cover rounded-lg border-2 border-gray-200 hover:border-indigo-400">
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-3">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
                </div>
            </div>
        </div>
    @endif
</div>