<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    @if ($editingId !== null)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'Create Template' : 'Edit Template' }}</h2>
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Template Name *</label><input type="text" wire:model="editing.name" placeholder="e.g. Order Shipped" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title *</label><input type="text" wire:model="editing.title" placeholder="Hello {customer_name}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">URL</label><input type="text" wire:model="editing.url" placeholder="/" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message *</label><textarea wire:model="editing.message" rows="3" placeholder="Your order #{order_number} has been shipped." class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Image</label><input type="text" wire:model="editing.image" placeholder="Image URL or path" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Icon</label><input type="text" wire:model="editing.icon" placeholder="Icon URL" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Badge</label><input type="text" wire:model="editing.badge" placeholder="Badge URL" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Priority</label>
                    <select wire:model="editing.priority" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($priorities as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">TTL (seconds)</label><input type="number" wire:model="editing.ttl" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Action Buttons</label>
                    <div class="space-y-2">
                        @foreach ($buttons as $index => $btn)
                            <div class="flex items-center gap-2">
                                <input type="text" wire:model="buttons.{{ $index }}.label" placeholder="Button label" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <input type="text" wire:model="buttons.{{ $index }}.url" placeholder="Button URL" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <button wire:click="removeButton({{ $index }})" class="text-red-500 hover:text-red-700">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button wire:click="addButton" class="mt-2 text-sm text-indigo-600 hover:underline">+ Add Button</button>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Available Variables</label>
                    <p class="text-xs text-gray-500">Use placeholders like <code>{customer_name}</code>, <code>{order_number}</code>, <code>{product_name}</code>, <code>{price}</code>, <code>{discount}</code>. They are replaced with live data when sending.</p>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="editing.is_active" class="rounded border-gray-300 text-indigo-600"> Active
                </label>
            </div>

            <div class="mt-6">
                <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Template</button>
            </div>
        </div>
    @else
        <div class="flex justify-end mb-4">
            <button wire:click="create" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">+ Create Template</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse ($templates as $template)
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5 flex flex-col">
                    <div class="flex items-start justify-between">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $template->name }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $template->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 text-gray-600' }}">{{ $template->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mt-3">{{ $template->title }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-3">{{ $template->message }}</p>
                    <div class="flex flex-wrap gap-1 mt-3">
                        <span class="text-[10px] px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $template->priority }}</span>
                        @if (count($template->action_buttons ?? [])) <span class="text-[10px] px-2 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">{{ count($template->action_buttons) }} buttons</span> @endif
                    </div>
                    <div class="flex gap-3 mt-4 pt-3 border-t border-gray-200 dark:border-gray-800 text-xs">
                        <button wire:click="edit({{ $template->id }})" class="text-indigo-600 hover:text-indigo-800">Edit</button>
                        <button wire:click="toggleActive({{ $template->id }})" class="text-amber-600 hover:text-amber-800">{{ $template->is_active ? 'Disable' : 'Enable' }}</button>
                        <button wire:click="delete({{ $template->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-12 text-center text-sm text-gray-500">No templates yet. Create reusable templates for your notifications.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $templates->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>
