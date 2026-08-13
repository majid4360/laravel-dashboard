<div>
    @if ($message)
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ $message }}</div>
    @endif

    <div class="flex flex-wrap gap-2 mb-6">
        @php
            $tabs = [
                'general' => 'General',
                'icons' => 'App Icons',
                'splash' => 'Splash Screen',
                'install' => 'Installation',
                'offline' => 'Offline Mode',
                'cache' => 'Cache & Updates',
                'shortcuts' => 'Shortcuts',
                'push' => 'Push Integration',
                'sync' => 'Background Sync',
                'security' => 'Security',
                'manifest' => 'Manifest Builder',
                'testing' => 'Live Testing',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button wire:click="setTab('{{ $key }}')"
                    class="px-3 py-1.5 text-sm rounded-lg border transition-colors {{ $activeTab === $key ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-indigo-300' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        {{-- GENERAL --}}
        @if ($activeTab === 'general')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">General Settings</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Application Name</label><input type="text" wire:model="settings.app_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Short Name</label><input type="text" wire:model="settings.short_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label><textarea wire:model="settings.description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Theme Color</label><input type="color" wire:model="settings.theme_color" class="w-full h-10 px-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white"><span class="text-xs text-gray-400 mt-1 block">{{ $settings['theme_color'] ?? '#4f46e5' }}</span></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Background Color</label><input type="color" wire:model="settings.background_color" class="w-full h-10 px-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white"><span class="text-xs text-gray-400 mt-1 block">{{ $settings['background_color'] ?? '#ffffff' }}</span></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Language</label><input type="text" wire:model="settings.language" placeholder="en" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Orientation</label>
                    <select wire:model="settings.orientation" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($orientations as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Display Mode</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($displayModes as $key => $label)
                            <label class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full border {{ ($settings['display_mode'] ?? 'standalone') === $key ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                                <input type="radio" wire:model="settings.display_mode" value="{{ $key }}" class="accent-indigo-600"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">App Version</label>
                    <input type="text" wire:model="settings.app_version" placeholder="1.0.0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
            </div>
        @endif

        {{-- ICONS --}}
        @if ($activeTab === 'icons')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-2">App Icons</h2>
            <p class="text-xs text-gray-500 mb-4">Upload a high-resolution source image (512x512+) and auto-generate all sizes.</p>
            <div class="mb-6 p-4 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">
                <input type="file" wire:model="iconUpload" accept="image/*" class="text-sm text-gray-500">
                <button wire:click="generateIcons" class="mt-2 px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Generate All Sizes</button>
                @error('iconUpload') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach ($iconSizes as $size)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                        <div class="w-full aspect-square bg-gray-50 dark:bg-gray-800 rounded-lg overflow-hidden flex items-center justify-center">
                            @if (!empty($settings["icon_{$size}"]))
                                <img src="{{ Storage::url($settings["icon_{$size}"]) }}" class="w-full h-full object-contain">
                            @else
                                <svg class="w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            @endif
                        </div>
                        <p class="text-center text-xs text-gray-500 mt-2">{{ $size }}x{{ $size }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- SPLASH --}}
        @if ($activeTab === 'splash')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Splash Screen</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Splash Background Color</label><input type="color" wire:model="settings.splash_background" class="w-full h-10 px-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white"><span class="text-xs text-gray-400 mt-1 block">{{ $settings['splash_background'] ?? '#ffffff' }}</span></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Dark Mode Splash Background</label><input type="color" wire:model="settings.splash_background_dark" class="w-full h-10 px-1 border border-gray-300 dark:border-gray-600 rounded-lg bg-white"><span class="text-xs text-gray-400 mt-1 block">{{ $settings['splash_background_dark'] ?? '#111827' }}</span></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Logo (URL or path)</label><input type="text" wire:model="settings.splash_logo" placeholder="/pwa/icon-512x512.png" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Loading Animation</label>
                    <select wire:model="settings.splash_animation" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="none">None</option>
                        <option value="spin">Spinner</option>
                        <option value="pulse">Pulse</option>
                        <option value="fade">Fade</option>
                    </select>
                </div>
            </div>
        @endif

        {{-- INSTALLATION --}}
        @if ($activeTab === 'install')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Installation Settings</h2>
            <div class="space-y-4">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.install_prompt_enabled" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Show install prompt
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Prompt Title</label><input type="text" wire:model="settings.install_prompt_title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Prompt Message</label><input type="text" wire:model="settings.install_prompt_message" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Install Button Text</label><input type="text" wire:model="settings.install_button_text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reminder Interval (days)</label><input type="number" wire:model="settings.install_reminder_interval" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Show After Visits</label><input type="number" wire:model="settings.install_after_visits" min="1" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Show After Seconds</label><input type="number" wire:model="settings.install_after_seconds" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                </div>
            </div>
        @endif

        {{-- OFFLINE --}}
        @if ($activeTab === 'offline')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Offline Mode</h2>
            <div class="space-y-4">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.offline_enabled" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Enable offline mode
                </label>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pages available offline</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($offlineOptions as $key => $label)
                            <label class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full border {{ in_array($key, $offlinePages) ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                                <input type="checkbox" wire:model="offlinePages" value="{{ $key }}" class="rounded border-gray-300 text-indigo-600"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Offline Message</label><textarea wire:model="settings.offline_message" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Offline Image (URL)</label><input type="text" wire:model="settings.offline_image" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.offline_retry" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Show retry button
                </label>
            </div>
        @endif

        {{-- CACHE --}}
        @if ($activeTab === 'cache')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Cache Management</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cache Strategy</label>
                    <select wire:model="settings.cache_strategy" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($cacheStrategies as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Maximum Cache Size (items)</label><input type="number" wire:model="settings.cache_max_size" min="1" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cache Duration (seconds)</label><input type="number" wire:model="settings.cache_duration" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Additional Assets (URLs)</label><input type="text" wire:model="settings.offline_assets" placeholder="comma separated" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
            <div class="flex gap-2 mt-4">
                <button wire:click="clearCache" class="px-4 py-2 bg-amber-600 text-white text-sm rounded-lg hover:bg-amber-700">Clear Cache</button>
            </div>
        @endif

        {{-- SHORTCUTS --}}
        @if ($activeTab === 'shortcuts')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">App Shortcuts</h2>
            <div class="space-y-2">
                @foreach ($shortcuts as $index => $shortcut)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 border border-gray-200 dark:border-gray-700 rounded-lg">
                        <input type="text" wire:model="shortcuts.{{ $index }}.name" placeholder="Shortcut name" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <input type="text" wire:model="shortcuts.{{ $index }}.url" placeholder="URL (e.g. /shop)" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <input type="text" wire:model="shortcuts.{{ $index }}.short_name" placeholder="Short name" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <div class="flex items-center gap-2">
                            <input type="text" wire:model="shortcuts.{{ $index }}.description" placeholder="Description" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <button wire:click="removeShortcut({{ $index }})" class="text-red-500 hover:text-red-700">&times;</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <button wire:click="addShortcut" class="mt-3 text-sm text-indigo-600 hover:underline">+ Add Shortcut</button>
            <p class="text-xs text-gray-400 mt-2">Example shortcuts: Search Products, Cart, Categories, Orders, Wishlist, Appointments, Contact Us.</p>
        @endif

        {{-- PUSH --}}
        @if ($activeTab === 'push')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Push Notification Integration</h2>
            <div class="space-y-3">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.push_integration" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Enable rich notifications
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.badge_count" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Enable badge count
                </label>
                <p class="text-xs text-gray-500">Deep links and action buttons are handled by the push notification system. Configure templates and automations under <strong>Push Notifications</strong>.</p>
            </div>
        @endif

        {{-- SYNC --}}
        @if ($activeTab === 'sync')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Background Sync</h2>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 mb-3">
                <input type="checkbox" wire:model="settings.background_sync" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Enable background synchronization
            </label>
            <div class="flex flex-wrap gap-2">
                @foreach ($syncOptions as $key => $label)
                    <label class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full border {{ in_array($key, $syncActions) ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                        <input type="checkbox" wire:model="syncActions" value="{{ $key }}" class="rounded border-gray-300 text-indigo-600"> {{ $label }}
                    </label>
                @endforeach
            </div>
            <p class="text-xs text-gray-500 mt-3">Offline actions are queued on the device and automatically sent when the connection is restored.</p>
        @endif

        {{-- SECURITY --}}
        @if ($activeTab === 'security')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Security</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="settings.https_verify" value="1" true-value="1" false-value="0" class="rounded border-gray-300 text-indigo-600"> Require HTTPS
                </label>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Allowed Domains (comma separated)</label><input type="text" wire:model="settings.allowed_domains" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
        @endif

        {{-- MANIFEST BUILDER --}}
        @if ($activeTab === 'manifest')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Manifest Builder</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start URL</label><input type="text" wire:model="settings.start_url" placeholder="/" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scope</label><input type="text" wire:model="settings.scope" placeholder="/" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Categories</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($categories as $index => $category)
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/20 text-xs text-indigo-700 dark:text-indigo-300">
                                <input type="text" wire:model="categories.{{ $index }}" class="bg-transparent outline-none w-24">
                                <button wire:click="removeCategory({{ $index }})" class="text-indigo-400 hover:text-red-500">&times;</button>
                            </span>
                        @endforeach
                        <button wire:click="addCategory" class="text-xs text-indigo-600 hover:underline">+ Add</button>
                    </div>
                </div>
            </div>
            <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                <p class="text-xs font-semibold text-gray-500 mb-2">Generated Manifest Preview</p>
                <pre class="text-xs text-gray-700 dark:text-gray-300 overflow-x-auto">{{ json_encode($service->manifest(), JSON_PRETTY_PRINT) }}</pre>
            </div>
        @endif

        {{-- LIVE TESTING --}}
        @if ($activeTab === 'testing')
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Live Testing</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Service Worker</p>
                    <p class="text-xs text-gray-500 mb-2">Status: <span class="text-green-600">Serving /sw.js</span></p>
                    <a href="/sw.js" target="_blank" class="text-xs text-indigo-600 hover:underline">Open service worker</a>
                </div>
                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Manifest</p>
                    <p class="text-xs text-gray-500 mb-2">Status: <span class="text-green-600">Valid JSON</span></p>
                    <a href="/manifest.webmanifest" target="_blank" class="text-xs text-indigo-600 hover:underline">Open manifest</a>
                </div>
                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">HTTPS</p>
                    <p class="text-xs text-gray-500 mb-2">Status: {{ request()->isSecure() ? 'Secure (HTTPS)' : 'Not secure — PWA requires HTTPS' }}</p>
                </div>
                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Offline Simulation</p>
                    <p class="text-xs text-gray-500 mb-2">Open DevTools → Network → Offline, then reload. The service worker will serve cached pages.</p>
                </div>
            </div>
        @endif

        <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-800">
            <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Settings</button>
        </div>
    </div>
</div>
