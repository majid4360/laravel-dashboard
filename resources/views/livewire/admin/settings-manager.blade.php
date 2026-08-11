<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        {{-- Tabs --}}
        <div class="lg:col-span-1">
            <nav class="space-y-1">
                @php $tabs = ['general' => 'General', 'security' => 'Security', 'notifications' => 'Notifications', 'integrations' => 'Integrations', 'about' => 'About Us', 'contact' => 'Contact Us', 'footer' => 'Footer', 'shop' => 'Shop Info', 'bank' => 'Bank Accounts']; @endphp
                @foreach ($tabs as $key => $label)
                    <button wire:click="setTab('{{ $key }}')" class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-lg transition-colors {{ $activeTab === $key ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-100' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- Tab Content --}}
        <div class="lg:col-span-3">
            @if ($activeTab === 'general')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">General Settings</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Site Name</label>
                            <input type="text" wire:model="settings.site_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Site Tagline</label>
                            <input type="text" wire:model="settings.site_tagline" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Site Description</label>
                        <textarea wire:model="settings.site_description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Admin Email</label>
                            <input type="email" wire:model="settings.admin_email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Timezone</label>
                            <select wire:model="settings.default_timezone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="UTC">UTC</option>
                                <option value="Asia/Tehran">Asia/Tehran</option>
                                <option value="America/New_York">America/New_York</option>
                                <option value="Europe/London">Europe/London</option>
                                <option value="Asia/Dubai">Asia/Dubai</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Currency</label>
                            <select wire:model="settings.default_currency" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="USD">USD</option>
                                <option value="IRR">IRR (Rial)</option>
                                <option value="EUR">EUR</option>
                                <option value="GBP">GBP</option>
                            </select>
                        </div>
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save General</button>
                </div>
            @endif

            @if ($activeTab === 'security')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Security Settings</h2>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="settings.force_https" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['force_https'] ?? '0') === '1' ? 'checked' : '' }}>
                        <label class="text-sm text-gray-700 dark:text-gray-300">Force HTTPS</label>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="settings.registration_enabled" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['registration_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                        <label class="text-sm text-gray-700 dark:text-gray-300">Enable User Registration</label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Minimum Password Length</label>
                            <input type="number" wire:model="settings.min_password_length" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Login Attempts</label>
                            <input type="number" wire:model="settings.login_attempts" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Security</button>
                </div>
            @endif

            @if ($activeTab === 'notifications')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Notification Settings</h2>
                    <div class="space-y-3">
                        @foreach (['notify_email' => 'Email Notifications', 'notify_sms' => 'SMS Notifications', 'notify_orders' => 'Order Updates', 'notify_messages' => 'Message Alerts', 'notify_promotions' => 'Promotional Emails'] as $key => $label)
                            <div class="flex items-center gap-2">
                                <input type="checkbox" wire:model="settings.{{ $key }}" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings[$key] ?? '0') === '1' ? 'checked' : '' }}>
                                <label class="text-sm text-gray-700 dark:text-gray-300">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Notifications</button>
                </div>
            @endif

            @if ($activeTab === 'integrations')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Integrations</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Google Analytics ID</label>
                            <input type="text" wire:model="settings.google_analytics_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="G-XXXXXXX">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">reCAPTCHA Site Key</label>
                            <input type="text" wire:model="settings.recaptcha_site_key" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">reCAPTCHA Secret Key</label>
                            <input type="text" wire:model="settings.recaptcha_secret_key" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mailchimp API Key</label>
                            <input type="text" wire:model="settings.mailchimp_api_key" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMS Provider</label>
                            <input type="text" wire:model="settings.sms_provider" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SMS API Key</label>
                            <input type="text" wire:model="settings.sms_api_key" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Integrations</button>
                </div>
            @endif

            @if ($activeTab === 'about')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">About Us</h2>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">About Image</label>
                        <div class="flex flex-wrap items-start gap-4">
                            @if ($settings['about_image'] ?? null)
                                <div class="relative">
                                    <img src="{{ Storage::url($settings['about_image']) }}" class="w-32 h-20 object-cover rounded border">
                                    <button type="button" wire:click="$set('settings.about_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                                </div>
                            @endif
                            <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="aboutImageUpload" class="hidden"></label>
                            <button type="button" wire:click="$set('pickerTarget', 'about_image')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title</label>
                        <input type="text" wire:model="settings.about_title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description 1</label>
                        <textarea wire:model="settings.about_description_1" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description 2</label>
                        <textarea wire:model="settings.about_description_2" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save About Us</button>
                </div>
            @endif

            @if ($activeTab === 'contact')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Contact Us</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                            <input type="text" wire:model="settings.contact_address" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone Number</label>
                            <input type="text" wire:model="settings.contact_phone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Second Phone Number</label>
                            <input type="text" wire:model="settings.contact_phone_2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile</label>
                            <input type="text" wire:model="settings.contact_mobile" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fax</label>
                            <input type="text" wire:model="settings.contact_fax" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" wire:model="settings.contact_email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                    </div>
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Social Media</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach (['contact_facebook' => 'Facebook', 'contact_instagram' => 'Instagram', 'contact_twitter' => 'Twitter', 'contact_linkedin' => 'LinkedIn', 'contact_whatsapp' => 'WhatsApp', 'contact_telegram' => 'Telegram'] as $key => $label)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ $label }}</label>
                                    <input type="text" wire:model="settings.{{ $key }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Google Maps Embed URL</label>
                        <input type="text" wire:model="settings.contact_map_embed" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://maps.google.com/...">
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Contact Us</button>
                </div>
            @endif

            @if ($activeTab === 'footer')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-5">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Footer Settings</h2>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Footer Style</label>
                        <div class="grid grid-cols-3 gap-3">
                            @foreach ([1 => 'Style One', 2 => 'Style Two', 3 => 'Style Three'] as $num => $label)
                                <button type="button" wire:click="$set('settings.footer_style', '{{ $num }}')" class="p-4 border-2 rounded-lg text-center text-sm transition-colors {{ ($settings['footer_style'] ?? '1') === (string) $num ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-indigo-300' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Footer Logo</label>
                        <div class="flex flex-wrap items-start gap-4">
                            @if ($settings['footer_logo'] ?? null)
                                <div class="relative">
                                    <img src="{{ Storage::url($settings['footer_logo']) }}" class="h-12 object-contain border rounded">
                                    <button type="button" wire:click="$set('settings.footer_logo', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                                </div>
                            @endif
                            <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="footerLogoUpload" class="hidden"></label>
                            <button type="button" wire:click="$set('pickerTarget', 'footer_logo')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Footer Services</label>
                            <button type="button" wire:click="addFooterService" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Service</button>
                        </div>
                        @forelse ($footerServices as $index => $service)
                            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-3 mb-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Service #{{ $index + 1 }}</span>
                                    <button wire:click="removeFooterService({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Title</label>
                                    <input type="text" wire:model="footerServices.{{ $index }}.title" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Description</label>
                                    <textarea wire:model="footerServices.{{ $index }}.description" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Image</label>
                                    <div class="flex items-start gap-3">
                                        @if ($service['image'] ?? null)
                                            <div class="relative">
                                                <img src="{{ Storage::url($service['image']) }}" class="w-16 h-12 object-cover rounded border">
                                                <button type="button" wire:click="$set('footerServices.{{ $index }}.image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                                            </div>
                                        @endif
                                        <button type="button" wire:click="openServiceImagePicker({{ $index }})" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No services yet.</p>
                        @endforelse
                    </div>

                    <div class="flex flex-wrap gap-4 text-sm pt-2">
                        <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.footer_show_watched_products" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['footer_show_watched_products'] ?? '0') === '1' ? 'checked' : '' }}> Show Watched Products</label>
                        <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.footer_back_to_top" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['footer_back_to_top'] ?? '1') === '1' ? 'checked' : '' }}> Back to Top Button</label>
                        <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.footer_subscription" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['footer_subscription'] ?? '1') === '1' ? 'checked' : '' }}> Subscription Form</label>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Copyright Description</label>
                        <input type="text" wire:model="settings.footer_copyright" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>

                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Footer</button>
                </div>
            @endif

            @if ($activeTab === 'shop')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-5">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Shop Info</h2>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Opening Hours Description</label>
                        <textarea wire:model="settings.shop_open_description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Weekly Hours</label>
                        <div class="space-y-2">
                            @foreach ($shopHours as $index => $hour)
                                <div class="flex flex-wrap items-center gap-3 border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                                    <div class="w-28">
                                        <input type="text" wire:model="shopHours.{{ $index }}.day" class="w-full px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="text-xs text-gray-500">Open</label>
                                        <input type="time" wire:model="shopHours.{{ $index }}.open" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200" {{ ($hour['closed'] ?? false) ? 'disabled' : '' }}>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="text-xs text-gray-500">Close</label>
                                        <input type="time" wire:model="shopHours.{{ $index }}.close" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200" {{ ($hour['closed'] ?? false) ? 'disabled' : '' }}>
                                    </div>
                                    <label class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400 ml-auto">
                                        <input type="checkbox" wire:model="shopHours.{{ $index }}.closed" class="rounded border-gray-300 text-indigo-600"> Closed
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Shop Info</button>
                </div>
            @endif

            @if ($activeTab === 'bank')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Bank Accounts</h2>
                        <button wire:click="addBankAccount" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">+ Add Account</button>
                    </div>

                    @forelse ($bankAccounts as $index => $acct)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Account #{{ $index + 1 }}</span>
                                <button wire:click="removeBankAccount({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Bank Name</label>
                                    <input type="text" wire:model="bankAccounts.{{ $index }}.bank_name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Cart Number</label>
                                    <input type="text" wire:model="bankAccounts.{{ $index }}.cart_number" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Terminal Id (optional)</label>
                                    <input type="text" wire:model="bankAccounts.{{ $index }}.terminal_id" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Gate Number (optional)</label>
                                    <input type="text" wire:model="bankAccounts.{{ $index }}.gate_number" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">User Name</label>
                                    <input type="text" wire:model="bankAccounts.{{ $index }}.user_name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Password</label>
                                    <input type="password" wire:model="bankAccounts.{{ $index }}.password" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-4 text-sm">
                                <label class="flex items-center gap-2 text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="bankAccounts.{{ $index }}.compute_to_irr" class="rounded border-gray-300 text-indigo-600"> Compute to IRR</label>
                                <label class="flex items-center gap-2 text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="bankAccounts.{{ $index }}.direct_redirect" class="rounded border-gray-300 text-indigo-600"> Direct Redirect</label>
                                <label class="flex items-center gap-2 text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="bankAccounts.{{ $index }}.is_active" class="rounded border-gray-300 text-indigo-600"> Active</label>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-6">No bank accounts yet. Click "+ Add Account" to add one.</p>
                    @endforelse

                    @if (count($bankAccounts))
                        <button wire:click="saveBankAccounts" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Bank Accounts</button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Image Picker Modal --}}
    @if ($pickerTarget)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Image</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-6">
                    <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false; let dt = new DataTransfer();
                            for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                            $refs.setPickerInput.files = dt.files;
                            $refs.setPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.setPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="setPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>
                    @if ($pickerNewUploads)
                        <div class="mb-4 flex flex-wrap gap-2 items-center">
                            @foreach ($pickerNewUploads as $upload)
                                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border">
                            @endforeach
                            <button wire:click="pickerUpload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50"><span wire:loading.remove>Upload & Select</span><span wire:loading>Uploading...</span></button>
                        </div>
                    @endif
                    @if ($pickerImages->count())
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            @foreach ($pickerImages as $image)
                                <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                                    <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-700 group-hover:border-indigo-400">
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
                    @else
                        <p class="text-sm text-gray-500 text-center py-8">No images yet.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
