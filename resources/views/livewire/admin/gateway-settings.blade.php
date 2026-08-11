<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Payment Gateways</h1>

    @if (session()->has('message'))
        <div class="p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- List --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Gateway</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($gateways as $g)
                    <tr class="text-gray-700 dark:text-gray-300 {{ $editingId === $g['id'] ? 'bg-indigo-50 dark:bg-indigo-900/20' : '' }}">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 dark:text-gray-100">{{ $g['name'] }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $g['slug'] }}</td>
                        <td class="px-4 py-3">{{ $g['sort_order'] }}</td>
                        <td class="px-4 py-3">
                            @if ($g['is_enabled'])
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">Enabled</span>
                            @else
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">Disabled</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="edit({{ $g['id'] }})" class="text-indigo-600 hover:underline text-sm">Settings</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Edit form --}}
    @if ($editingId !== null)
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-6 max-w-2xl space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Gateway Settings – {{ $name }}</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Display Name (FA)</label>
                    <input type="text" wire:model="name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug</label>
                    <input type="text" wire:model="slug" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Gateway Type</label>
                    <select wire:model="type" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach (\App\Services\Payments\Gateways\GatewayRegistry::list() as $g)
                            <option value="{{ $g['type'] }}">{{ $g['label'] }} ({{ $g['type'] }})</option>
                        @endforeach
                        <option value="manual">Manual / Offline</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort Order</label>
                    <input type="number" min="1" max="20" wire:model="sortOrder" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Description</label>
                <textarea wire:model="description" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="isEnabled" class="rounded border-gray-300 text-indigo-600"> Enabled</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="tomanToRial" class="rounded border-gray-300 text-indigo-600"> Toman→Rial</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="directRedirect" class="rounded border-gray-300 text-indigo-600"> Direct redirect</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="testMode" class="rounded border-gray-300 text-indigo-600"> Test mode</label>
            </div>

            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Min amount</label>
                    <input type="number" step="0.01" wire:model="minAmount" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Max amount</label>
                    <input type="number" step="0.01" wire:model="maxAmount" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
            </div>

            <fieldset class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-3">
                    <legend class="text-xs font-semibold text-gray-500 px-1">Credentials</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">شناسه ترمینال</label>
                            <input type="text" wire:model="apiTerminalId" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">نام کاربری</label>
                            <input type="text" wire:model="apiUsername" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">رمز عبور</label>
                            <input type="password" wire:model="apiPassword" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="{{ strlen($apiPassword) ? '••••••••' : '' }}">
                        </div>
                    </div>
                </fieldset>

            <div class="flex gap-3 pt-2">
                <button wire:click="save" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Settings</button>
                <button wire:click="testConnection" type="button" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800">Test Connection</button>
                <button wire:click="$set('editingId', null)" type="button" class="px-4 py-2 text-sm text-gray-500 hover:underline">Cancel</button>
            </div>
        </div>
    @endif
</div>
