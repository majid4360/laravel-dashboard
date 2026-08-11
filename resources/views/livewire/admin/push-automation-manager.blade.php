<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-4">
        <select wire:model.live="filterCategory" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category }}">{{ ucfirst($category) }}</option>
            @endforeach
        </select>
    </div>

    <div class="space-y-3">
        @forelse ($automations as $automation)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $automation->name }}</p>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $automation->category }}</span>
                            @if ($automation->is_enabled)
                                <span class="text-[10px] px-2 py-0.5 rounded bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300">Enabled</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Event: <code>{{ $automation->event }}</code></p>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 line-clamp-1">{{ $automation->title }} — {{ $automation->message }}</p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button wire:click="edit({{ $automation->id }})" class="text-indigo-600 hover:text-indigo-800 text-xs">Configure</button>
                        <button wire:click="toggleEnabled({{ $automation->id }})" class="text-xs px-3 py-1 rounded-lg {{ $automation->is_enabled ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 hover:bg-green-200' }}">{{ $automation->is_enabled ? 'Disable' : 'Enable' }}</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-12 text-center text-sm text-gray-500">No automations found.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $automations->links(data: ['scrollTo' => false]) }}</div>

    {{-- Edit modal --}}
    @if ($editingId !== null)
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="cancel"></div>
        <div class="fixed inset-y-0 right-0 z-[410] w-full max-w-md bg-white dark:bg-gray-900 shadow-2xl border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
            <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Configure Automation</h3>
                <button wire:click="cancel" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div class="p-5 space-y-4">
                <p class="text-xs text-gray-500">Event: <code>{{ $editing['event'] }}</code></p>
                <div><label class="block text-xs text-gray-500 mb-1">Title</label><input type="text" wire:model="editing.title" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Message</label><textarea wire:model="editing.message" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-xs text-gray-500 mb-1">URL</label><input type="text" wire:model="editing.url" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Priority</label>
                        <select wire:model="editing.priority" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach ($priorities as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="block text-xs text-gray-500 mb-1">Delay (minutes)</label><input type="number" wire:model="editing.delay_minutes" min="0" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                </div>
                <p class="text-xs text-gray-500">Variables available: <code>{customer_name}</code>, <code>{product_name}</code>, <code>{price}</code>, <code>{order_number}</code>, <code>{discount}</code>, <code>{url}</code></p>
                <div class="pt-4 border-t border-gray-200 dark:border-gray-800">
                    <button wire:click="save" class="w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Automation</button>
                </div>
            </div>
        </div>
    @endif
</div>
