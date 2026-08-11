<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">{{ $editingId ? 'Edit Redirect' : 'Add Redirect' }}</h2>
            <div class="space-y-3">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Old URL *</label><input type="text" wire:model="oldUrl" placeholder="/old-page" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">New URL</label><input type="text" wire:model="newUrl" placeholder="/new-page or https://..." class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Code</label>
                    <select wire:model="statusCode" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($codes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">{{ $editingId ? 'Update' : 'Add' }} Redirect</button>
                    @if ($editingId)
                        <button wire:click="resetForm" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">All Redirects</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search redirects..." class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 mb-4">
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse ($redirects as $redirect)
                    <div class="flex items-center justify-between p-3 border border-gray-200 dark:border-gray-700 rounded-lg text-sm">
                        <div class="min-w-0 flex-1">
                            <p class="text-gray-800 dark:text-gray-200 truncate"><span class="text-gray-400 text-xs mr-1">{{ $redirect->status_code }}</span>{{ $redirect->old_url }}</p>
                            <p class="text-xs text-gray-500 truncate">→ {{ $redirect->new_url ?? '(gone)' }} · {{ $redirect->hit_count }} hits</p>
                        </div>
                        <div class="flex items-center gap-2 ml-2 flex-shrink-0">
                            <span class="text-[10px] px-1.5 py-0.5 rounded {{ $redirect->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $redirect->is_active ? 'Active' : 'Inactive' }}</span>
                            <button wire:click="edit({{ $redirect->id }})" class="text-indigo-600 hover:text-indigo-800 text-xs">Edit</button>
                            <button wire:click="toggleActive({{ $redirect->id }})" class="text-amber-600 hover:text-amber-800 text-xs">{{ $redirect->is_active ? 'Disable' : 'Enable' }}</button>
                            <button wire:click="delete({{ $redirect->id }})" class="text-red-600 hover:text-red-800 text-xs">Delete</button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-6">No redirects yet.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $redirects->links(data: ['scrollTo' => false]) }}</div>
        </div>
    </div>
</div>
