<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- LIST --}}
    @if ($editingId === null && $previewId === null)
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-wrap gap-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search menus..." class="w-full sm:w-56 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Create Menu</button>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Menu Name</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Items</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Updated</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($menus as $menu)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $menu->name }}</td>
                            <td class="px-4 py-3">
                                @foreach (($menu->locations ?? []) as $loc)
                                    <span class="inline-block text-xs px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 mr-1">{{ $loc }}</span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $menu->items_count }}</td>
                            <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $menu->status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : ($menu->status === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-700') }}">{{ ucfirst($menu->status) }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $menu->updated_at->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium space-x-1 whitespace-nowrap">
                                <button wire:click="preview({{ $menu->id }})" class="text-gray-500 hover:text-gray-700">Preview</button>
                                <button wire:click="edit({{ $menu->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                                <button wire:click="duplicate({{ $menu->id }})" class="text-blue-600 hover:text-blue-800">Duplicate</button>
                                <button wire:click="export({{ $menu->id }})" class="text-teal-600 hover:text-teal-800">Export</button>
                                <button wire:click="delete({{ $menu->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No menus found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $menus->links(data: ['scrollTo' => false]) }}</div>
    @endif

    {{-- BUILDER --}}
    @if ($editingId !== null)
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'Create Menu' : 'Edit Menu' }}</h2>
            <div class="flex gap-2">
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back to List</button>
                <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Menu</button>
            </div>
        </div>

        {{-- Menu properties --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6 space-y-4">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Menu Properties</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label><input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug</label><input type="text" wire:model="slug" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label><textarea wire:model="description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                    <select wire:model="type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="navigation">Navigation</option>
                        <option value="mega">Mega Menu</option>
                        <option value="offcanvas">Off-Canvas</option>
                        <option value="bottom_nav">Bottom Navigation</option>
                        <option value="sidebar">Sidebar</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                    <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="disabled">Disabled</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Locations</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($locations as $key => $label)
                            <label class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full border {{ in_array($key, $this->locations) ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                                <input type="checkbox" wire:model="locations" value="{{ $key }}" class="rounded border-gray-300 text-indigo-600"> {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <div class="mt-3 space-y-2">
                        @foreach ($customLocations as $index => $loc)
                            <div class="flex items-center gap-2">
                                <input type="text" wire:model="customLocations.{{ $index }}" placeholder="Custom location key (e.g. mobile_sidebar)"
                                       class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <button type="button" wire:click="removeCustomLocation({{ $index }})" class="text-red-500 hover:text-red-700 text-sm px-1">&times;</button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" wire:click="addCustomLocation" class="mt-2 text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">+ Add Location</button>
                </div>
            </div>
        </div>

        {{-- Tree builder --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Menu Items</h3>
                <div class="flex gap-2">
                    <button wire:click="expandAll" class="px-2 py-1 text-xs rounded border border-gray-300 dark:border-gray-600 hover:bg-gray-50">Expand All</button>
                    <button wire:click="collapseAll" class="px-2 py-1 text-xs rounded border border-gray-300 dark:border-gray-600 hover:bg-gray-50">Collapse</button>
                    <button wire:click="addItem" class="px-3 py-1 bg-indigo-600 text-white text-xs rounded">+ Add Item</button>
                </div>
            </div>
            <div class="p-4" wire:key="tree">
                @if (!count($tree))
                    <p class="text-sm text-gray-500 text-center py-6">No items yet. Click "+ Add Item" to start building.</p>
                @else
                    @foreach ($tree as $key => $item)
                        @if ($item['parent_key'] === null)
                            @include('livewire.admin.menu-tree-node', ['key' => $key])
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
    @endif

    {{-- PREVIEW --}}
    @if ($preview)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-lg max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $preview->name }}</h3>
                    <button wire:click="closePreview" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5">
                    @php $rootItems = $preview->items()->whereNull('parent_id')->orderBy('sort_order')->get(); @endphp
                    <ul class="space-y-1">
                        @foreach ($rootItems as $item)
                            <li class="py-1"><span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $item->title }}</span>
                                @include('livewire.admin.menu-preview-children', ['items' => $item->children])
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif
</div>