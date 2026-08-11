<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- LIST VIEW --}}
    @if ($editingId === null && $previewId === null)
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-wrap gap-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search guides..." class="w-full sm:w-56 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                </select>
                <select wire:model.live="filterGender" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All Genders</option>
                    <option value="unisex">Unisex</option>
                    <option value="men">Men</option>
                    <option value="women">Women</option>
                    <option value="kids">Kids</option>
                    <option value="girls">Girls</option>
                    <option value="boys">Boys</option>
                </select>
            </div>
            <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Create Size Guide</button>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Gender</th>
                        <th class="px-4 py-3">Region</th>
                        <th class="px-4 py-3">Sizes</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Updated</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($guides as $guide)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $guide->name }}</p>
                                @if ($guide->brand)
                                    <p class="text-xs text-gray-400">{{ $guide->brand->name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $guide->categories->pluck('name')->take(2)->join(', ') }}</td>
                            <td class="px-4 py-3 text-sm capitalize">{{ $guide->gender }}</td>
                            <td class="px-4 py-3 text-sm uppercase text-gray-500">{{ $guide->region }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $guide->rows_count }}</td>
                            <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $guide->status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700' }}">{{ ucfirst($guide->status) }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $guide->updated_at->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium space-x-1 whitespace-nowrap">
                                <button wire:click="preview({{ $guide->id }})" class="text-gray-500 hover:text-gray-700">Preview</button>
                                <button wire:click="edit({{ $guide->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                                <button wire:click="duplicate({{ $guide->id }})" class="text-blue-600 hover:text-blue-800">Duplicate</button>
                                <button wire:click="delete({{ $guide->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-gray-500">No size guides found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $guides->links(data: ['scrollTo' => false]) }}</div>
    @endif

    {{-- EDIT FORM --}}
    @if ($editingId !== null)
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'Create Size Guide' : 'Edit Size Guide' }}</h2>
            <div class="flex gap-2">
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back to List</button>
                <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Guide</button>
            </div>
        </div>

        <div class="space-y-6">
            {{-- General --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">General Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Guide Name *</label>
                        <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea wire:model="description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Gender</label>
                        <select wire:model="gender" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach (['unisex' => 'Unisex', 'men' => 'Men', 'women' => 'Women', 'kids' => 'Kids', 'girls' => 'Girls', 'boys' => 'Boys'] as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Region</label>
                        <select wire:model="region" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach (['international' => 'International', 'us' => 'US', 'eu' => 'EU', 'uk' => 'UK', 'asia' => 'Asia', 'australia' => 'Australia'] as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Brand (optional)</label>
                        <select wire:model="brand_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">None</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Unit</label>
                        <select wire:model="default_unit" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="cm">Centimeters (cm)</option>
                            <option value="in">Inches (in)</option>
                            <option value="mm">Millimeters (mm)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fit Type</label>
                        <select wire:model="fit_type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="slim">Slim Fit</option>
                            <option value="regular">Regular Fit</option>
                            <option value="relaxed">Relaxed Fit</option>
                            <option value="oversized">Oversized</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stretch Level</label>
                        <select wire:model="stretch_level" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="none">None</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                        <input type="number" wire:model="sort_order" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Categories</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($categories as $cat)
                                <button type="button" wire:click="toggleCategory({{ $cat->id }})" class="px-3 py-1.5 text-xs rounded-full transition-colors {{ in_array((string) $cat->id, $selectedCategories) ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200' }}">{{ $cat->name }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Dynamic Table --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Measurement Table</h3>
                    <div class="flex gap-2">
                        <button wire:click="addColumn" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg">+ Add Column</button>
                        <button wire:click="addRow" class="px-3 py-1.5 bg-emerald-600 text-white text-xs rounded-lg">+ Add Size Row</button>
                    </div>
                </div>
                @error('rows') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('columns') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-gray-200 dark:border-gray-700">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800/50">
                                @foreach ($columns as $colIndex => $col)
                                    <th class="p-2 border border-gray-200 dark:border-gray-700 align-top">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Col {{ $colIndex + 1 }}</span>
                                            <div class="flex gap-0.5">
                                                <button wire:click="moveColumnUp({{ $colIndex }})" class="text-gray-400 hover:text-gray-600 text-xs">&uarr;</button>
                                                <button wire:click="moveColumnDown({{ $colIndex }})" class="text-gray-400 hover:text-gray-600 text-xs">&darr;</button>
                                                @if (count($columns) > 1)
                                                    <button wire:click="removeColumn({{ $colIndex }})" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                                                @endif
                                            </div>
                                        </div>
                                        <input type="text" wire:model="columns.{{ $colIndex }}.name" placeholder="Column name" class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 mb-1">
                                        <input type="text" wire:model="columns.{{ $colIndex }}.unit" placeholder="Unit (cm)" class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </th>
                                @endforeach
                                <th class="p-2 border border-gray-200 dark:border-gray-700"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $rowIndex => $row)
                                <tr>
                                    <td class="p-2 border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center gap-1">
                                            <div class="flex flex-col">
                                                <button wire:click="moveRowUp({{ $rowIndex }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&uarr;</button>
                                                <button wire:click="moveRowDown({{ $rowIndex }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&darr;</button>
                                            </div>
                                            <input type="text" wire:model="rows.{{ $rowIndex }}.label" placeholder="Size" class="w-full px-2 py-1 text-xs font-semibold border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        </div>
                                    </td>
                                    @foreach ($columns as $colIndex => $col)
                                        <td class="p-2 border border-gray-200 dark:border-gray-700">
                                            <input type="text" wire:model="values.{{ $row['key'] }}.{{ $col['key'] }}" placeholder="84 / 84-88 / text" class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        </td>
                                    @endforeach
                                    <td class="p-2 border border-gray-200 dark:border-gray-700">
                                        <div class="flex gap-1 justify-center">
                                            <button wire:click="duplicateRow({{ $rowIndex }})" title="Duplicate" class="text-blue-500 hover:text-blue-700 text-xs">⧉</button>
                                            @if (count($rows) > 1)
                                                <button wire:click="removeRow({{ $rowIndex }})" title="Delete" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-400">Values accept a single number, a range (84-88), or text (One Size, Adjustable).</p>
            </div>

            {{-- Additional Info --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Additional Information</h3>
                <div class="grid grid-cols-1 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Model Information</label><textarea wire:model="model_information" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Model is 178 cm tall, wearing size M."></textarea></div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fabric Notes</label><textarea wire:model="fabric_notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Shrinkage</label><textarea wire:model="shrinkage_notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Washing Notes</label><textarea wire:model="washing_notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Measurement Instructions</label>
                        <textarea wire:model="measurement_instructions" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Chest: Measure around the fullest part of your chest.&#10;Waist: Measure around your natural waistline."></textarea>
                    </div>
                </div>
            </div>

            {{-- Images --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Measurement Illustrations</h3>
                    <button wire:click="addImageFromPicker" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg">+ Add Image</button>
                </div>
                <div class="flex flex-wrap gap-3">
                    @forelse ($images as $index => $img)
                        <div class="relative">
                            <img src="{{ Storage::url($img) }}" class="w-28 h-20 object-cover rounded border">
                            <button wire:click="removeImage({{ $index }})" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No illustrations yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- PREVIEW --}}
    @if ($preview)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900 z-10">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $preview->name }}</h3>
                        <p class="text-xs text-gray-500">{{ ucfirst($preview->gender) }} · {{ strtoupper($preview->region) }} · {{ $preview->fit_type }} fit</p>
                    </div>
                    <button wire:click="closePreview" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5 space-y-5">
                    @if ($preview->description)
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $preview->description }}</p>
                    @endif
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border border-gray-200 dark:border-gray-700">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800/50">
                                    @foreach ($preview->columns as $col)
                                        <th class="p-2 border border-gray-200 dark:border-gray-700 text-left">{{ $col->name }}{{ $col->unit ? ' (' . $col->unit . ')' : '' }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview->rows as $row)
                                    <tr>
                                        @foreach ($preview->columns as $col)
                                            @php $val = $row->values->firstWhere('column_id', $col->id); @endphp
                                            <td class="p-2 border border-gray-200 dark:border-gray-700 font-medium">{{ $val?->value ?? '—' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($preview->measurement_instructions)
                        <div>
                            <h4 class="text-xs font-semibold text-gray-500 uppercase mb-2">Measurement Instructions</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $preview->measurement_instructions }}</p>
                        </div>
                    @endif
                    @if ($preview->model_information)
                        <p class="text-sm text-gray-500 italic">{{ $preview->model_information }}</p>
                    @endif
                    @if ($preview->images->count())
                        <div class="flex flex-wrap gap-3">
                            @foreach ($preview->images as $img)
                                <img src="{{ Storage::url($img->image) }}" class="w-40 h-28 object-cover rounded border">
                            @endforeach
                        </div>
                    @endif
                    <div class="flex gap-3 pt-2">
                        <button onclick="window.print()" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Print</button>
                        <button wire:click="closePreview" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($pickerTarget)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Illustration</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-6">
                    <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false; let dt = new DataTransfer();
                            for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                            $refs.sgPickerInput.files = dt.files;
                            $refs.sgPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.sgPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="sgPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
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
                    @php $pickerImages = \App\Models\Image::latest()->paginate(20, pageName: 'sgPickerPage'); @endphp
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
