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
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Template Name *</label><input type="text" wire:model="editing.name" placeholder="e.g. OTP Verification" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                    <select wire:model="editing.type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Provider</label>
                    <select wire:model="editing.provider_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="">Default provider</option>
                        @foreach ($providers as $provider)
                            <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pattern ID (for OTP)</label><input type="text" wire:model="editing.pattern_id" placeholder="e.g. 12345" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message Body *</label><textarea wire:model="editing.template" rows="4" placeholder="Your verification code is %code%." class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Available Variables</label>
                    <p class="text-xs text-gray-500">Use placeholders like <code>%code%</code>, <code>%name%</code>, <code>%site_name%</code>. Shortcodes such as <code>%site_name%</code> are auto-resolved.</p>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label><textarea wire:model="editing.description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <label class="inline-flex items-end gap-2 text-sm text-gray-700 dark:text-gray-300 pb-1">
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
                    <p class="text-xs text-gray-500 mt-1">{{ $template->type }}@if ($template->pattern_id) · pattern {{ $template->pattern_id }}@endif</p>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-2 line-clamp-3">{{ $template->template }}</p>
                    <div class="flex flex-wrap gap-1 mt-3">
                        <span class="text-[10px] px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $template->provider?->name ?? 'Default provider' }}</span>
                    </div>
                    <div class="flex gap-3 mt-4 pt-3 border-t border-gray-200 dark:border-gray-800 text-xs">
                        <button wire:click="edit({{ $template->id }})" class="text-indigo-600 hover:text-indigo-800">Edit</button>
                        <button wire:click="toggleActive({{ $template->id }})" class="text-amber-600 hover:text-amber-800">{{ $template->is_active ? 'Disable' : 'Enable' }}</button>
                        <button wire:click="delete({{ $template->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-12 text-center text-sm text-gray-500">No templates yet. Create reusable SMS templates.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $templates->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>