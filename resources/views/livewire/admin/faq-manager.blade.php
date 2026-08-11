<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- LIST --}}
    @if ($editingId === null && $previewId === null)
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-wrap gap-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search FAQ groups..." class="w-full sm:w-56 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button wire:click="saveDisplaySettings" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Save Display Settings</button>
                <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Create FAQ Group</button>
            </div>
        </div>

        {{-- Display Settings --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4 mb-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Accordion Behavior</label>
                <select wire:model="displaySettings.allow_multiple" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="0">Only one open</option>
                    <option value="1">Multiple open</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">First Item</label>
                <select wire:model="displaySettings.first_item_open" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="0">All collapsed</option>
                    <option value="1">Open by default</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Icons</label>
                <select wire:model="displaySettings.icon_style" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="plus">Plus / Minus</option>
                    <option value="chevron">Chevron</option>
                    <option value="arrow">Arrow</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Animation</label>
                <select wire:model="displaySettings.animation_speed" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="fast">Fast</option>
                    <option value="normal">Normal</option>
                    <option value="slow">Slow</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Style</label>
                <select wire:model="displaySettings.style" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="default">Default</option>
                    <option value="bordered">Bordered</option>
                    <option value="filled">Filled</option>
                    <option value="minimal">Minimal</option>
                    <option value="card">Card</option>
                </select>
            </div>
            <div class="flex items-end pb-1">
                <label class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="displaySettings.enable_search" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($displaySettings['enable_search'] ?? '1') === '1' ? 'checked' : '' }}> Search</label>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">FAQ Group</th>
                        <th class="px-4 py-3">Assigned To</th>
                        <th class="px-4 py-3">Questions</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Updated</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($groups as $group)
                        @php
                            $assigned = collect([
                                $group->products_count ?? 0 ? $group->products_count . ' products' : null,
                            ])->filter()->join(', ');
                            $global = !($group->products_count ?? 0);
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $group->title }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $global ? 'Global' : $assigned }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $group->items_count }}</td>
                            <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $group->status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700' }}">{{ ucfirst($group->status) }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $group->updated_at->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium space-x-1 whitespace-nowrap">
                                <button wire:click="preview({{ $group->id }})" class="text-gray-500 hover:text-gray-700">Preview</button>
                                <button wire:click="edit({{ $group->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                                <button wire:click="duplicate({{ $group->id }})" class="text-blue-600 hover:text-blue-800">Duplicate</button>
                                <button wire:click="delete({{ $group->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No FAQ groups found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $groups->links(data: ['scrollTo' => false]) }}</div>
    @endif

    {{-- FORM --}}
    @if ($editingId !== null)
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'Create FAQ Group' : 'Edit FAQ Group' }}</h2>
            <div class="flex gap-2">
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back to List</button>
                <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Group</button>
            </div>
        </div>

        <div class="space-y-6">
            {{-- General --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">General Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Group Name *</label>
                        <input type="text" wire:model="title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('title') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea wire:model="description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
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
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Admin Notes (internal only)</label>
                        <textarea wire:model="adminNotes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                </div>
            </div>

            {{-- Assignments --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Assignments <span class="text-xs text-gray-400 font-normal">(leave all empty = Global)</span></h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Products</label>
                        <div class="max-h-40 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-lg p-2 space-y-1">
                            @forelse ($products as $product)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="selectedProducts" value="{{ $product->id }}" class="rounded border-gray-300 text-indigo-600"> {{ $product->name }}</label>
                            @empty
                                <p class="text-xs text-gray-500">No products.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Categories</label>
                        <div class="max-h-40 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-lg p-2 space-y-1">
                            @foreach ($categories as $cat)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="selectedCategories" value="{{ $cat->id }}" class="rounded border-gray-300 text-indigo-600"> {{ $cat->name }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Brands</label>
                        <div class="max-h-40 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-lg p-2 space-y-1">
                            @foreach ($brands as $brand)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="selectedBrands" value="{{ $brand->id }}" class="rounded border-gray-300 text-indigo-600"> {{ $brand->name }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Services</label>
                        <div class="max-h-40 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-lg p-2 space-y-1">
                            @foreach ($services as $service)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="selectedServices" value="{{ $service->id }}" class="rounded border-gray-300 text-indigo-600"> {{ $service->name }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Questions --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Questions ({{ count($items) }})</h3>
                    <button wire:click="addItem" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg">+ Add Question</button>
                </div>
                @error('items') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="space-y-3">
                    @foreach ($items as $index => $item)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Q{{ $index + 1 }}</span>
                                <div class="flex gap-1">
                                    <button wire:click="moveItemUp({{ $index }})" class="text-gray-400 hover:text-gray-600 text-xs">&uarr;</button>
                                    <button wire:click="moveItemDown({{ $index }})" class="text-gray-400 hover:text-gray-600 text-xs">&darr;</button>
                                    <button wire:click="duplicateItem({{ $index }})" title="Duplicate" class="text-blue-500 hover:text-blue-700 text-xs">⧉</button>
                                    <button wire:click="removeItem({{ $index }})" title="Delete" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" wire:model="items.{{ $index }}.question" placeholder="Question" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <select wire:model="items.{{ $index }}.icon" class="px-2 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    @foreach (['❓', '📦', '🚚', '💳', '🔄', '🛡️', '📞', '💰'] as $icon)
                                        <option value="{{ $icon }}">{{ $icon }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <textarea wire:model="items.{{ $index }}.answer" rows="2" placeholder="Answer" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                            <div class="flex gap-4 text-xs">
                                <label class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="items.{{ $index }}.is_open_default" class="rounded border-gray-300 text-indigo-600"> Open by default</label>
                                <label class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="items.{{ $index }}.status" value="active" class="rounded border-gray-300 text-indigo-600" {{ $item['status'] === 'active' ? 'checked' : '' }}> Active</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- PREVIEW --}}
    @if ($preview)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-lg max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900 z-10">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $preview->title }}</h3>
                        <p class="text-xs text-gray-500">{{ $preview->items->count() }} questions</p>
                    </div>
                    <button wire:click="closePreview" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5">
                    @if ($preview->description)
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">{{ $preview->description }}</p>
                    @endif
                    <div class="space-y-2">
                        @foreach ($preview->items as $i => $item)
                            <details {{ $i === 0 ? 'open' : '' }} class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                                <summary class="flex items-center justify-between px-4 py-3 cursor-pointer bg-gray-50 dark:bg-gray-800/50 text-sm font-medium text-gray-800 dark:text-gray-200">
                                    <span>{{ $item->icon ? $item->icon . ' ' : '' }}{{ $item->question }}</span>
                                    <span class="text-gray-400">▾</span>
                                </summary>
                                <div class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $item->answer }}</div>
                            </details>
                        @endforeach
                    </div>
                    <div class="flex gap-3 mt-4">
                        <button onclick="window.print()" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Print</button>
                        <button wire:click="closePreview" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
