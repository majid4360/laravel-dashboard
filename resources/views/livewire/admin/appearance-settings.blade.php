<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    @php
        $defaults = ['primary_color' => '#4f46e5', 'secondary_color' => '#7c3aed', 'link_color' => '#4f46e5', 'background_color' => '#f9fafb'];
    @endphp

    <form wire:submit="save" class="space-y-6 max-w-3xl">
        {{-- Favicon --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Favicon</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Favicon (32x32 PNG)</label>
                    <div class="flex flex-wrap items-start gap-3">
                        @if ($settings['favicon'] ?? null)
                            <img src="{{ Storage::url($settings['favicon']) }}" class="w-8 h-8 border rounded">
                        @endif
                        <label class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/png,image/x-icon" wire:model="faviconUpload" class="hidden"></label>
                        <button type="button" wire:click="$set('pickerTarget', 'favicon')" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Retina Favicon (64x64 PNG)</label>
                    <div class="flex flex-wrap items-start gap-3">
                        @if ($settings['favicon_retina'] ?? null)
                            <img src="{{ Storage::url($settings['favicon_retina']) }}" class="w-8 h-8 border rounded">
                        @endif
                        <label class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/png" wire:model="faviconRetinaUpload" class="hidden"></label>
                        <button type="button" wire:click="$set('pickerTarget', 'favicon_retina')" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Logo --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Logo</h3>
            <div class="flex flex-wrap items-start gap-4">
                @if ($settings['logo'] ?? null)
                    <div class="relative">
                        <img src="{{ Storage::url($settings['logo']) }}" class="h-12 object-contain border rounded">
                        <button type="button" wire:click="$set('settings.logo', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                    </div>
                @endif
                <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="logoUpload" class="hidden"></label>
                <button type="button" wire:click="$set('pickerTarget', 'logo')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
            </div>
        </div>

        {{-- Colors --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Colors</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Primary Color</label>
                    <input type="color" wire:model="settings.primary_color" class="w-full h-10 rounded border border-gray-300 dark:border-gray-600 cursor-pointer">
                    <button type="button" wire:click="$set('settings.primary_color', '{{ $defaults['primary_color'] }}')" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Reset</button>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Secondary Color</label>
                    <input type="color" wire:model="settings.secondary_color" class="w-full h-10 rounded border border-gray-300 dark:border-gray-600 cursor-pointer">
                    <button type="button" wire:click="$set('settings.secondary_color', '{{ $defaults['secondary_color'] }}')" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Reset</button>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link Color</label>
                    <input type="color" wire:model="settings.link_color" class="w-full h-10 rounded border border-gray-300 dark:border-gray-600 cursor-pointer">
                    <button type="button" wire:click="$set('settings.link_color', '{{ $defaults['link_color'] }}')" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Reset</button>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Background Color</label>
                    <input type="color" wire:model="settings.background_color" class="w-full h-10 rounded border border-gray-300 dark:border-gray-600 cursor-pointer">
                    <button type="button" wire:click="$set('settings.background_color', '{{ $defaults['background_color'] }}')" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Reset</button>
                </div>
            </div>
        </div>

        {{-- Background Image --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Background</h3>
            <div class="flex flex-wrap items-start gap-4">
                @if ($settings['background_image'] ?? null)
                    <div class="relative">
                        <img src="{{ Storage::url($settings['background_image']) }}" class="w-32 h-20 object-cover rounded border">
                        <button type="button" wire:click="$set('settings.background_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                    </div>
                @endif
                <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="bgImageUpload" class="hidden"></label>
                <button type="button" wire:click="$set('pickerTarget', 'bg_image')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
                @if ($settings['background_image'] ?? null)
                    <button type="button" wire:click="$set('settings.background_image', null)" class="px-4 py-2 border border-red-300 dark:border-red-700 text-red-600 rounded-lg text-sm hover:bg-red-50 dark:hover:bg-red-900/20">Remove Image</button>
                @endif
            </div>
        </div>

        {{-- Notification Bar --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Notification Bar</h3>
            <div class="flex flex-wrap items-start gap-4 mb-3">
                @if ($settings['notif_bar_image'] ?? null)
                    <div class="relative">
                        <img src="{{ Storage::url($settings['notif_bar_image']) }}" class="w-24 h-12 object-cover rounded border">
                        <button type="button" wire:click="$set('settings.notif_bar_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                    </div>
                @endif
                <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload GIF/Image<input type="file" accept="image/*" wire:model="notifImageUpload" class="hidden"></label>
                <button type="button" wire:click="$set('pickerTarget', 'notif_bar_image')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
                @if ($settings['notif_bar_image'] ?? null)
                    <button type="button" wire:click="$set('settings.notif_bar_image', null)" class="px-4 py-2 border border-red-300 dark:border-red-700 text-red-600 rounded-lg text-sm hover:bg-red-50 dark:hover:bg-red-900/20">Remove Image</button>
                @endif
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notification Link</label>
                <input type="text" wire:model="settings.notif_bar_link" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
            </div>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.notif_bar_sticky" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['notif_bar_sticky'] ?? '0') === '1' ? 'checked' : '' }}> Sticky</label>
                <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.notif_bar_first_page_only" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['notif_bar_first_page_only'] ?? '0') === '1' ? 'checked' : '' }}> First Page Only</label>
                <label class="flex items-center gap-2 text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.notif_bar_desktop_only" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['notif_bar_desktop_only'] ?? '0') === '1' ? 'checked' : '' }}> Desktop Only</label>
            </div>
        </div>

        {{-- Mobile Appearance --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Mobile Appearance</h3>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Menu Logo</label>
                <div class="flex flex-wrap items-start gap-4">
                    @if ($settings['mobile_menu_logo'] ?? null)
                        <div class="relative">
                            <img src="{{ Storage::url($settings['mobile_menu_logo']) }}" class="h-12 object-contain border rounded">
                            <button type="button" wire:click="$set('settings.mobile_menu_logo', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                        </div>
                    @endif
                    <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="mobileLogoUpload" class="hidden"></label>
                    <button type="button" wire:click="$set('pickerTarget', 'mobile_menu_logo')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
                    @if ($settings['mobile_menu_logo'] ?? null)
                        <button type="button" wire:click="$set('settings.mobile_menu_logo', null)" class="px-4 py-2 border border-red-300 dark:border-red-700 text-red-600 rounded-lg text-sm hover:bg-red-50 dark:hover:bg-red-900/20">Remove Logo</button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Background Color</label>
                    <input type="color" wire:model="settings.mobile_background_color" class="w-full h-10 rounded border border-gray-300 dark:border-gray-600 cursor-pointer">
                    <button type="button" wire:click="$set('settings.mobile_background_color', '#f9fafb')" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Reset</button>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Background Image</label>
                    <div class="flex flex-wrap items-start gap-3">
                        @if ($settings['mobile_background_image'] ?? null)
                            <img src="{{ Storage::url($settings['mobile_background_image']) }}" class="w-24 h-16 object-cover rounded border">
                        @endif
                        <label class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="mobileBgImageUpload" class="hidden"></label>
                        <button type="button" wire:click="$set('pickerTarget', 'mobile_bg_image')" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                        @if ($settings['mobile_background_image'] ?? null)
                            <button type="button" wire:click="$set('settings.mobile_background_image', null)" class="px-3 py-1.5 border border-red-300 dark:border-red-700 text-red-600 rounded text-sm hover:bg-red-50 dark:hover:bg-red-900/20">Remove</button>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Notification Bar</label>
                <div class="flex flex-wrap items-start gap-3">
                    @if ($settings['mobile_notif_bar_image'] ?? null)
                        <div class="relative">
                            <img src="{{ Storage::url($settings['mobile_notif_bar_image']) }}" class="w-24 h-12 object-cover rounded border">
                            <button type="button" wire:click="$set('settings.mobile_notif_bar_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                        </div>
                    @endif
                    <label class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm cursor-pointer hover:bg-gray-50">Upload GIF/Image<input type="file" accept="image/*" wire:model="mobileNotifImageUpload" class="hidden"></label>
                    <button type="button" wire:click="$set('pickerTarget', 'mobile_notif_image')" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                    @if ($settings['mobile_notif_bar_image'] ?? null)
                        <button type="button" wire:click="$set('settings.mobile_notif_bar_image', null)" class="px-3 py-1.5 border border-red-300 dark:border-red-700 text-red-600 rounded text-sm hover:bg-red-50 dark:hover:bg-red-900/20">Remove</button>
                    @endif
                </div>
                <div class="mt-3">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Notification Link</label>
                    <input type="text" wire:model="settings.mobile_notif_bar_link" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
                </div>
                <label class="flex items-center gap-2 mt-3 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.mobile_notif_bar_sticky" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['mobile_notif_bar_sticky'] ?? '0') === '1' ? 'checked' : '' }}> Sticky on Mobile</label>
            </div>
        </div>

        {{-- Default Image --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Default Image (fallback for missing product/brand/category images)</h3>
            <div class="flex items-start gap-4">
                @if ($settings['default_image'] ?? null)
                    <div class="relative">
                        <img src="{{ Storage::url($settings['default_image']) }}" class="w-20 h-20 object-cover rounded border">
                        <button type="button" wire:click="$set('settings.default_image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                    </div>
                @endif
                <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="defaultImageUpload" class="hidden"></label>
                <button type="button" wire:click="$set('pickerTarget', 'default_image')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
            </div>
        </div>

        <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save All Settings</button>
    </form>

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
                            $refs.appPickerInput.files = dt.files;
                            $refs.appPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.appPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="appPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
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
