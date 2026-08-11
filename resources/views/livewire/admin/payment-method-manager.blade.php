<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Test Mode</th>
                    <th class="px-4 py-3">Fee</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($methods as $method)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $method->name }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $method->is_enabled ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700' }}">{{ $method->is_enabled ? 'Enabled' : 'Disabled' }}</span></td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $method->test_mode ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $method->additional_fee > 0 ? '$' . number_format($method->additional_fee, 2) : '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="edit({{ $method->id }})" class="text-indigo-600 hover:text-indigo-900 text-sm">Configure</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">No payment methods.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($editingId)
        @php $method = \App\Models\PaymentMethod::find($editingId); @endphp
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-md p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Configure {{ $method?->name }}</h3>
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="is_enabled" class="rounded border-gray-300 text-indigo-600">
                        <label class="text-sm text-gray-700 dark:text-gray-300">Enabled</label>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="test_mode" class="rounded border-gray-300 text-indigo-600">
                        <label class="text-sm text-gray-700 dark:text-gray-300">Test Mode</label>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Additional Fee</label>
                        <input type="number" step="0.01" wire:model="additional_fee" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Supported Currencies</label>
                        <input type="text" wire:model="supported_currencies" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="USD, EUR...">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-500 mb-1">Instructions</label>
                        <textarea wire:model="instructions" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 mt-4">
                    <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                    <button wire:click="cancel" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
