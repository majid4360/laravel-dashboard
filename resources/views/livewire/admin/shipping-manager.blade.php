<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Shipping Zones</h3>
        @if ($editingZoneId === null)
            <button wire:click="createZone" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Add Zone</button>
        @endif
    </div>

    @if ($editingZoneId !== null)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editingZoneId === -1 ? 'New Zone' : 'Edit Zone' }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Zone Name *</label>
                    <input type="text" wire:model="zoneName" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Countries covered</label>
                    <select multiple wire:model="zoneCountries" size="{{ min(8, count($countries)) }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($countries as $code => $name)
                            <option value="{{ $code }}">{{ $code }} — {{ $name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple. Leave empty to apply to <strong>all countries</strong> (Rest of World).</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" wire:model="zoneActive" class="rounded border-gray-300 text-indigo-600">
                <label class="text-sm text-gray-700 dark:text-gray-300">Active</label>
            </div>

            <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Shipping Methods</h4>
                    <button wire:click="addMethod" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Method</button>
                </div>
                @forelse ($methodForms as $index => $mf)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2 mb-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Method #{{ $index + 1 }}</span>
                            <button wire:click="removeMethod({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <input type="text" wire:model="methodForms.{{ $index }}.name" placeholder="Method name" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            <select wire:model="methodForms.{{ $index }}.type" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="flat_rate">Flat Rate</option>
                                <option value="free_shipping">Free Shipping</option>
                                <option value="local_pickup">Local Pickup</option>
                                <option value="weight_based">Weight Based</option>
                                <option value="price_based">Price Based</option>
                            </select>
                            <input type="number" step="0.01" wire:model="methodForms.{{ $index }}.cost" placeholder="Cost" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input type="number" step="0.01" wire:model="methodForms.{{ $index }}.free_threshold" placeholder="Free shipping threshold" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="methodForms.{{ $index }}.is_active" class="rounded border-gray-300 text-indigo-600"> Active</label>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-3 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No methods yet.</p>
                @endforelse
            </div>

            <div class="flex gap-3">
                <button wire:click="saveZone" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Zone</button>
                <button wire:click="cancelZone" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Zone</th>
                    <th class="px-4 py-3">Countries</th>
                    <th class="px-4 py-3">Methods</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($zones as $zone)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $zone->name }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            @if ($zone->countries)
                                {{ collect($zone->countries)->map(fn ($c) => $countries[$c] ?? $c)->implode(', ') }}
                            @else
                                <span class="text-green-600">All countries</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $zone->methods_count }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $zone->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-700' }}">{{ $zone->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="px-4 py-3 text-right text-sm font-medium space-x-2">
                            <button wire:click="editZone({{ $zone->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                            <button wire:click="deleteZone({{ $zone->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">No shipping zones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $zones->links(data: ['scrollTo' => false]) }}</div>
</div>
