<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    @if (!$productId)
        <p class="text-sm text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/50 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-6 text-center">Save the product first to build its content sections.</p>
    @else
        <div class="space-y-4">
            {{-- Add Section --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">Add Content Section</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach ($typeLabels as $key => $label)
                        <button type="button" wire:click="addSection('{{ $key }}')" class="px-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:border-indigo-400 hover:text-indigo-600 transition-colors">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Sections --}}
            @forelse ($builder as $index => $section)
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border {{ $section['status'] === 'hidden' ? 'border-gray-300 dark:border-gray-700 opacity-70' : 'border-gray-200 dark:border-gray-800' }} overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <div class="flex flex-col">
                                <button type="button" wire:click="moveSectionUp({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&uarr;</button>
                                <button type="button" wire:click="moveSectionDown({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&darr;</button>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wide bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">{{ $section['type'] }}</span>
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $section['title'] }}</span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="toggleSection({{ $index }})" class="text-xs {{ $section['status'] === 'active' ? 'text-green-600' : 'text-gray-400' }}">{{ $section['status'] === 'active' ? 'Active' : 'Hidden' }}</button>
                            <button type="button" wire:click="duplicateSection({{ $index }})" title="Duplicate" class="text-blue-500 hover:text-blue-700 text-xs">⧉</button>
                            <button type="button" wire:click="removeSection({{ $index }})" title="Delete" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                        </div>
                    </div>

                    <div class="p-4 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Section Title</label>
                                <input type="text" wire:model="builder.{{ $index }}.title" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Icon (emoji)</label>
                                <input type="text" wire:model="builder.{{ $index }}.icon" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="📦">
                            </div>
                        </div>

                        {{-- SPECIFICATIONS --}}
                        @if ($section['type'] === 'specifications')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Specification Rows</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add Row</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="flex items-center gap-2 mb-1">
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.key" placeholder="Specification name" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="Value" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <button type="button" wire:click="duplicateItem({{ $index }}, {{ $ii }})" class="text-blue-500 text-xs">⧉</button>
                                        <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                    </div>
                                @endforeach
                            </div>

                        {{-- FAQ --}}
                        @elseif ($section['type'] === 'faq')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Questions</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add Question</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="border border-gray-200 dark:border-gray-700 rounded p-2 mb-2 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.key" placeholder="Question" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.data.icon" placeholder="Icon" class="w-14 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <button type="button" wire:click="duplicateItem({{ $index }}, {{ $ii }})" class="text-blue-500 text-xs">⧉</button>
                                            <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                        </div>
                                        <textarea wire:model="builder.{{ $index }}.items.{{ $ii }}.value" rows="2" placeholder="Answer" class="w-full px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                                    </div>
                                @endforeach
                            </div>

                        {{-- PROS & CONS --}}
                        @elseif ($section['type'] === 'pros_cons')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-xs font-semibold text-green-600">Advantages ✓</label>
                                        <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                    </div>
                                    @foreach ($section['items'] as $ii => $item)
                                        @if (($item['key'] ?? 'pros') === 'pros')
                                            <div class="flex items-center gap-2 mb-1">
                                                <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="Advantage" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                                <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-xs font-semibold text-red-600">Disadvantages ✗</label>
                                        <button type="button" wire:click="$set('builder.{{ $index }}.items', [...@js($builder[$index]['items'] ?? []), ['id' => null, 'key' => 'cons', 'value' => '', 'data' => []]])" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                    </div>
                                    @foreach ($section['items'] as $ii => $item)
                                        @if (($item['key'] ?? 'pros') === 'cons')
                                            <div class="flex items-center gap-2 mb-1">
                                                <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="Disadvantage" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                                <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                        {{-- MEDIA --}}
                        @elseif ($section['type'] === 'media')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Media Items</label>
                                    <button type="button" wire:click="addMedia({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add Media</button>
                                </div>
                                @foreach ($section['media'] as $mi => $media)
                                    <div class="border border-gray-200 dark:border-gray-700 rounded p-2 mb-2 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <select wire:model="builder.{{ $index }}.media.{{ $mi }}.type" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                                @foreach (['youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'aparat' => 'Aparat', 'mp4' => 'MP4', 'audio' => 'Audio', 'pdf' => 'PDF', 'image' => 'Image'] as $mk => $mv)
                                                    <option value="{{ $mk }}">{{ $mv }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.title" placeholder="Title" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <button type="button" wire:click="removeMedia({{ $index }}, {{ $mi }})" class="text-red-500 text-xs">&times;</button>
                                        </div>
                                        <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.url" placeholder="URL (YouTube / Vimeo / file URL)" class="w-full px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.description" placeholder="Description" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            @if ($media['thumbnail'])
                                                <img src="{{ Storage::url($media['thumbnail']) }}" class="w-12 h-8 object-cover rounded border">
                                            @endif
                                            <button type="button" wire:click="openThumbnailPicker({{ $index }}, {{ $mi }})" class="px-2 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-xs hover:bg-gray-50">Thumb</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        {{-- RATINGS --}}
                        @elseif ($section['type'] === 'ratings')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Rating Rows</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="flex items-center gap-2 mb-1">
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.key" placeholder="Criteria (e.g. Design)" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <input type="number" step="0.1" max="10" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="Score" class="w-20 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <input type="color" wire:model="builder.{{ $index }}.items.{{ $ii }}.data.color" class="w-10 h-8 border border-gray-300 dark:border-gray-600 rounded" title="Color">
                                        <button type="button" wire:click="duplicateItem({{ $index }}, {{ $ii }})" class="text-blue-500 text-xs">⧉</button>
                                        <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                    </div>
                                @endforeach
                            </div>

                        {{-- REVIEW CRITERIA --}}
                        @elseif ($section['type'] === 'review_criteria')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Review Criteria (labels)</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="flex items-center gap-2 mb-1">
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.key" placeholder="e.g. Battery, Camera, Performance" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <button type="button" wire:click="duplicateItem({{ $index }}, {{ $ii }})" class="text-blue-500 text-xs">⧉</button>
                                        <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                    </div>
                                @endforeach
                            </div>

                        {{-- DOWNLOADS --}}
                        @elseif ($section['type'] === 'downloads')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Download Items</label>
                                    <button type="button" wire:click="addMedia({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add Download</button>
                                </div>
                                @foreach ($section['media'] as $mi => $media)
                                    <div class="border border-gray-200 dark:border-gray-700 rounded p-2 mb-2 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.title" placeholder="Title (e.g. Manual)" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <button type="button" wire:click="removeMedia({{ $index }}, {{ $mi }})" class="text-red-500 text-xs">&times;</button>
                                        </div>
                                        <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.url" placeholder="File URL" class="w-full px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <div class="grid grid-cols-3 gap-2">
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.file_path" placeholder="Version" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.description" placeholder="Size (e.g. 2.4 MB)" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                            <input type="text" wire:model="builder.{{ $index }}.media.{{ $mi }}.thumbnail" placeholder="Language" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        {{-- WARRANTY --}}
                        @elseif ($section['type'] === 'warranty')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><label class="block text-xs text-gray-500 mb-1">Warranty Period</label><input type="text" wire:model="builder.{{ $index }}.settings.period" placeholder="e.g. 24 months" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                                <div><label class="block text-xs text-gray-500 mb-1">Warranty PDF URL</label><input type="text" wire:model="builder.{{ $index }}.settings.pdf" placeholder="https://..." class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                                <div class="sm:col-span-2"><label class="block text-xs text-gray-500 mb-1">Coverage</label><textarea wire:model="builder.{{ $index }}.settings.coverage" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                                <div class="sm:col-span-2"><label class="block text-xs text-gray-500 mb-1">Conditions</label><textarea wire:model="builder.{{ $index }}.settings.conditions" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs text-gray-500 mb-1">Service Centers</label>
                                    <div class="flex items-center gap-2 mb-1">
                                        <input type="text" wire:model="builder.{{ $index }}.settings.service_centers" placeholder="City: Address" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <p class="text-[10px] text-gray-400">Separate multiple centers with a new line.</p>
                                </div>
                            </div>

                        {{-- PACKAGE CONTENTS --}}
                        @elseif ($section['type'] === 'package_contents')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Contents</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-gray-400">•</span>
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="e.g. Charger, USB cable" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                    </div>
                                @endforeach
                            </div>

                        {{-- SIZE GUIDE --}}
                        @elseif ($section['type'] === 'size_guide')
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Select Size Guide</label>
                                <select wire:model="builder.{{ $index }}.settings.size_guide_id" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    <option value="">None</option>
                                    @foreach ($sizeGuides as $guide)
                                        <option value="{{ $guide->id }}">{{ $guide->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                        {{-- SIMILAR PRODUCTS --}}
                        @elseif ($section['type'] === 'similar_products')
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="text-xs text-gray-500">Similar Products</label>
                                    <button type="button" wire:click="addItem({{ $index }})" class="px-2 py-1 bg-indigo-600 text-white text-[10px] rounded">+ Add</button>
                                </div>
                                @foreach ($section['items'] as $ii => $item)
                                    <div class="flex items-center gap-2 mb-1">
                                        <input type="number" wire:model="builder.{{ $index }}.items.{{ $ii }}.key" placeholder="Product ID" class="w-28 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <input type="text" wire:model="builder.{{ $index }}.items.{{ $ii }}.value" placeholder="Product name (label)" class="flex-1 px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <button type="button" wire:click="removeItem({{ $index }}, {{ $ii }})" class="text-red-500 text-xs">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-10 text-center">
                    <p class="text-sm text-gray-500 dark:text-gray-400">No content sections yet. Add a section above to start building product content.</p>
                </div>
            @endforelse

            @if (count($builder))
                <button type="button" wire:click="save" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Content Builder</button>
            @endif
        </div>

        {{-- Thumbnail Picker --}}
        @if ($pickerTarget === 'thumbnail')
            <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-2xl max-h-[80vh] flex flex-col">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Thumbnail</h3>
                        <button type="button" wire:click="$set('pickerTarget', null)" class="text-gray-400 hover:text-gray-600">&times;</button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-6">
                        <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                            x-on:drop.prevent="
                                dragging = false; let dt = new DataTransfer();
                                for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                                $refs.pibPickerInput.files = dt.files;
                                $refs.pibPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                            " class="mb-6">
                            <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 cursor-pointer" @click="$refs.pibPickerInput.click()">
                                <p class="text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                                <input x-ref="pibPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model="pickerNewUploads">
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
                        @php $pickerImages = \App\Models\Image::latest()->paginate(20, pageName: 'pibPickerPage'); @endphp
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
    @endif
</div>
