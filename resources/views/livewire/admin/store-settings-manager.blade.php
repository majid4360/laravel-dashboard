<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-1">
            <nav class="space-y-1">
                @foreach (['general' => 'General', 'email' => 'Email / SMTP', 'inventory' => 'Inventory'] as $key => $label)
                    <button wire:click="setTab('{{ $key }}')" class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-lg transition-colors {{ $activeTab === $key ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}">{{ $label }}</button>
                @endforeach
            </nav>
        </div>

        <div class="lg:col-span-3">
            @if ($activeTab === 'general')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">General Store Settings</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Store Name</label><input type="text" wire:model="settings.store_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Store Phone</label><input type="text" wire:model="settings.store_phone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Store Email</label><input type="email" wire:model="settings.store_email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label><input type="text" wire:model="settings.store_address" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Currency</label><input type="text" wire:model="settings.currency" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Timezone</label><select wire:model="settings.timezone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"><option value="UTC">UTC</option><option value="Asia/Tehran">Asia/Tehran</option><option value="America/New_York">America/New_York</option><option value="Europe/London">Europe/London</option></select></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Weight Unit</label><select wire:model="settings.weight_unit" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"><option value="kg">kg</option><option value="lb">lb</option><option value="g">g</option></select></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Order Prefix</label><input type="text" wire:model="settings.order_prefix" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    </div>
                    <button wire:click="save" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                </div>
            @endif

            @if ($activeTab === 'email')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Email / SMTP</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMTP Host</label><input type="text" wire:model="settings.smtp_host" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMTP Port</label><input type="text" wire:model="settings.smtp_port" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMTP Username</label><input type="text" wire:model="settings.smtp_username" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMTP Password</label><input type="password" wire:model="settings.smtp_password" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sender Name</label><input type="text" wire:model="settings.sender_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sender Email</label><input type="email" wire:model="settings.sender_email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email Logo</label>
                            <div class="flex items-center gap-3">
                                @if ($settings['email_logo'] ?? null)
                                    <img src="{{ Storage::url($settings['email_logo']) }}" class="h-10 border rounded">
                                @endif
                                <label class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm cursor-pointer">Upload<input type="file" accept="image/*" wire:model="logoUpload" class="hidden"></label>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email Footer</label>
                            <textarea wire:model="settings.email_footer" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                        </div>
                    </div>
                    <button wire:click="save" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                </div>
            @endif

            @if ($activeTab === 'inventory')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Inventory Settings</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Low Stock Level</label><input type="number" wire:model="settings.low_stock_level" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.out_of_stock_email" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['out_of_stock_email'] ?? '0') === '1' ? 'checked' : '' }}> Out of Stock Email Alert</label>
                        </div>
                    </div>
                    <button wire:click="save" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                </div>
            @endif
        </div>
    </div>
</div>
