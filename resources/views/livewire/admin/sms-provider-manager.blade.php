<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    @if ($editingId !== null)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editingId === -1 ? 'Create Provider' : 'Edit Provider' }}</h2>
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label><input type="text" wire:model="editing.name" placeholder="e.g. Kavenegar Main" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Driver</label>
                    <select wire:model="editing.driver" wire:change="selectDriver" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($drivers as $key => $class)
                            <option value="{{ $key }}">{{ $key }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sender / Line Number</label><input type="text" wire:model="editing.sender" placeholder="e.g. 1000200300" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Priority</label><input type="number" wire:model="editing.priority" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Timeout (seconds)</label><input type="number" wire:model="editing.timeout" min="1" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max / Minute</label><input type="number" wire:model="editing.max_per_minute" min="1" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>

                @foreach ($fieldDefs as $field)
                    <div class="{{ ($field['key'] ?? '') === 'api_key' || ($field['key'] ?? '') === 'password' ? 'sm:col-span-2' : '' }}">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ $field['label'] ?? ucwords(str_replace('_', ' ', $field['key'])) }}</label>
                        @if (($field['type'] ?? 'text') === 'select')
                            <select wire:model="config.{{ $field['key'] }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                @foreach (($field['options'] ?? []) as $optKey => $optLabel)
                                    <option value="{{ $optKey }}">{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        @elseif (($field['type'] ?? 'text') === 'password')
                            <input type="password" wire:model="config.{{ $field['key'] }}" placeholder="{{ $field['placeholder'] ?? '' }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @else
                            <input type="text" wire:model="config.{{ $field['key'] }}" placeholder="{{ $field['placeholder'] ?? '' }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @endif
                    </div>
                @endforeach

                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label><textarea wire:model="editing.description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div class="flex items-end gap-4 pb-1">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="editing.is_active" class="rounded border-gray-300 text-indigo-600"> Active
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="editing.is_default" class="rounded border-gray-300 text-indigo-600"> Default
                    </label>
                </div>
            </div>

            <div class="mt-6">
                <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Provider</button>
            </div>
        </div>
    @else
        <div class="flex justify-end mb-4">
            <button wire:click="create" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">+ Add Provider</button>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                        <th class="px-4 py-3">Provider</th>
                        <th class="px-4 py-3">Driver</th>
                        <th class="px-4 py-3">Balance</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($providers as $provider)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900 dark:text-gray-100">
                                    {{ $provider->name }}
                                    @if ($provider->is_default) <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">default</span> @endif
                                </p>
                                <p class="text-xs text-gray-500">{{ $provider->sender }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $provider->driver }}</td>
                            <td class="px-4 py-3">
                                @php $credit = $creditResults[$provider->id] ?? ($provider->credit?->toArray() ?? null); @endphp
                                @if ($credit)
                                    <span class="{{ ($credit['low'] ?? false) ? 'text-amber-600' : 'text-gray-900 dark:text-gray-100' }}">{{ number_format($credit['balance'] ?? 0, 2) }} {{ $credit['currency'] ?? '' }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                                <button wire:click="refreshCredit({{ $provider->id }})" class="ml-2 text-xs text-indigo-600 hover:text-indigo-800">refresh</button>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $provider->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 text-gray-600' }}">{{ $provider->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3 flex gap-3 text-xs">
                                <button wire:click="edit({{ $provider->id }})" class="text-indigo-600 hover:text-indigo-800">Edit</button>
                                <button wire:click="toggleActive({{ $provider->id }})" class="text-amber-600 hover:text-amber-800">{{ $provider->is_active ? 'Disable' : 'Enable' }}</button>
                                <button wire:click="setDefault({{ $provider->id }})" class="text-blue-600 hover:text-blue-800">Default</button>
                                <button wire:click="delete({{ $provider->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No providers configured yet. Add your first SMS provider.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $providers->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>