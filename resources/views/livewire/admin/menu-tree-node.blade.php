@php
    $item = $tree[$key] ?? null;
    $depth = $depth ?? 0;
    $children = collect($tree)->filter(fn ($i) => $i['parent_key'] === $key)->keys()->values();
    $isExpanded = in_array($key, $expanded);
@endphp
@if ($item)
    <div class="mb-1" style="margin-left: {{ $depth * 20 }}px" wire:key="node-{{ $key }}">
        <div class="flex items-center gap-2 px-3 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-900 {{ $editingItemKey === $key ? 'ring-2 ring-indigo-400' : '' }}">
            <div class="flex flex-col">
                <button wire:click="moveItemUp('{{ $key }}')" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&uarr;</button>
                <button wire:click="moveItemDown('{{ $key }}')" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&darr;</button>
            </div>
            @if (count($children))
                <button wire:click="toggleExpand('{{ $key }}')" class="text-gray-500 hover:text-gray-700 text-sm w-4">{{ $isExpanded ? '▾' : '▸' }}</button>
            @else
                <span class="w-4 text-gray-300">·</span>
            @endif
            @if ($item['icon'])
                <span class="w-4 flex justify-center">
                    @include('livewire.admin.menu-icon', ['icon' => $item['icon']])
                </span>
            @endif
            <span class="text-sm font-medium text-gray-800 dark:text-gray-200 flex-1">{{ $item['title'] }}</span>
            <span class="text-[10px] uppercase text-gray-400">{{ $item['type'] }}</span>
            @if ($item['badge'])
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300">{{ $item['badge'] }}</span>
            @endif
            <div class="flex gap-1.5">
                <button wire:click="addItem('{{ $key }}')" title="Add child" class="text-emerald-500 hover:text-emerald-700 text-xs">+</button>
                <button wire:click="duplicateItem('{{ $key }}')" title="Duplicate" class="text-blue-500 hover:text-blue-700 text-xs">⧉</button>
                <button wire:click="editItem('{{ $key }}')" title="Edit" class="text-indigo-500 hover:text-indigo-700 text-xs">✎</button>
                <button wire:click="removeItem('{{ $key }}')" title="Delete" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
            </div>
        </div>

        {{-- Inline editor --}}
        @if ($editingItemKey === $key)
            <div class="mt-2 p-3 border border-indigo-300 dark:border-indigo-700 rounded-lg bg-indigo-50/50 dark:bg-indigo-900/10 space-y-2" style="margin-left: {{ $depth * 20 }}px">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">Title</label><input type="text" wire:model="itemTitle" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">Subtitle</label><input type="text" wire:model="itemSubtitle" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">Type</label>
                        <select wire:model="itemType" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach ($itemTypes as $ik => $il)
                                <option value="{{ $ik }}">{{ $il }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-gray-400 mt-1">{{ $typeGuides[$itemType] ?? '' }}</p>
                    </div>
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">URL</label><input type="text" wire:model="itemUrl" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5">Icon</label>
                        <input type="text" wire:model="itemIcon" placeholder="🚚" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                        <p class="text-[10px] text-gray-400 mt-1">Paste a URL/path from an icon site:
                            <a href="https://fontawesome.com/icons" target="_blank" class="text-indigo-500 hover:underline">FontAwesome</a> ·
                            <a href="https://heroicons.com/" target="_blank" class="text-indigo-500 hover:underline">Heroicons</a> ·
                            <a href="https://lucide.dev/icons/" target="_blank" class="text-indigo-500 hover:underline">Lucide</a> ·
                            <a href="https://www.svgrepo.com/" target="_blank" class="text-indigo-500 hover:underline">SVG Repo</a>
                        </p>
                    </div>
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">Badge</label><input type="text" wire:model="itemBadge" placeholder="New / Sale" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div>
                        <label class="block text-[10px] text-gray-500 mb-0.5">Permission (role)</label>
                        <select wire:model="itemPermission" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Everyone</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->slug }}" {{ $itemPermission === $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-gray-400 mt-1">Only users with this role will see the item.</p>
                    </div>
                    <div><label class="block text-[10px] text-gray-500 mb-0.5">Visibility</label>
                        <select wire:model="itemVisibility" class="w-full px-2 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Everyone</option>
                            <option value="guest">Guests only</option>
                            <option value="auth">Logged in</option>
                            <option value="admin">Admins</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button wire:click="applyItemEdit" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded">Save Item</button>
                    <button wire:click="cancelItemEdit" class="px-3 py-1.5 bg-gray-100 dark:bg-gray-800 text-xs rounded">Cancel</button>
                </div>
            </div>
        @endif

        {{-- Children --}}
        @if ($isExpanded)
            @foreach ($children as $childKey)
                @include('livewire.admin.menu-tree-node', ['key' => $childKey, 'depth' => $depth + 1])
            @endforeach
        @endif
    </div>
@endif
