<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">All Popups</h3>
        @if (!$editing)
            <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">+ Add Popup</button>
        @endif
    </div>

    @if ($editing)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">{{ $editing->exists ? 'Edit Popup' : 'New Popup' }}</h3>
            <form wire:submit="save" class="space-y-5 max-w-2xl">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                        <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea wire:model="description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Button Text</label>
                        <input type="text" wire:model="button_text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="e.g. Learn More">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Button URL</label>
                        <input type="text" wire:model="button_url" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="https://...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Style</label>
                        <select wire:model="style" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="information">Information</option>
                            <option value="advertisement">Advertisement</option>
                            <option value="exit_website">Exit Website</option>
                            <option value="contact_form">Contact Form</option>
                            <option value="empty">Empty</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Image</label>
                        <div class="flex items-start gap-4">
                            @if ($image)
                                <div class="relative">
                                    <img src="{{ Storage::url($image) }}" class="w-28 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                    <button type="button" wire:click="$set('image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                                </div>
                            @endif
                            <button type="button" wire:click="$set('pickerTarget', 'popup')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Upload Image</button>
                        </div>
                        @if ($upload) <img src="{{ $upload->temporaryUrl() }}" class="mt-2 w-28 h-20 object-cover rounded border"> @endif
                    </div>

                    {{-- Trigger Conditions --}}
                    <div class="md:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-4">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Trigger Conditions</h4>

                        {{-- 1. Trigger Type --}}
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Trigger Type</label>
                            <select wire:model.live="trigger_type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="on_load">On Page Load — Shows after X seconds delay</option>
                                <option value="on_scroll">On Scroll — Shows after scrolling X% down or up</option>
                                <option value="on_exit">On Page Exit — Shows when the mouse leaves the top of the page (exit intent)</option>
                                <option value="after_time">After X Time — Shows after X seconds (separate from page load)</option>
                            </select>
                            @if ($trigger_type === 'on_load')
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The popup will appear automatically after the specified delay once the page has loaded.</p>
                            @elseif ($trigger_type === 'on_scroll')
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The popup will trigger when the user scrolls past the specified percentage, in the chosen direction.</p>
                            @elseif ($trigger_type === 'on_exit')
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The popup will appear when the user moves their cursor toward the browser's close/menu bar, indicating they intend to leave.</p>
                            @elseif ($trigger_type === 'after_time')
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The popup will appear after the specified number of seconds, regardless of page load timing.</p>
                            @endif
                        </div>

                        {{-- 2. Delay (on_load / after_time) --}}
                        @if ($trigger_type === 'on_load' || $trigger_type === 'after_time')
                            <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delay (seconds)</label>
                                <input type="number" wire:model="trigger_delay" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" min="0" max="3600">
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Number of seconds to wait before showing the popup. Set to 0 for immediate display.</p>
                            </div>
                        @endif

                        {{-- 3. Scroll Direction & Percent (on_scroll) --}}
                        @if ($trigger_type === 'on_scroll')
                            <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scroll Direction</label>
                                    <select wire:model="scroll_direction" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <option value="down">Scroll Down — user scrolls downward past the threshold</option>
                                        <option value="up">Scroll Up — user scrolls back up past the threshold</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scroll Percent (%)</label>
                                    <input type="number" wire:model="scroll_percent" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" min="0" max="100">
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The percentage of the page the user must scroll before the popup appears. E.g., 50 = halfway down the page.</p>
                                </div>
                            </div>
                        @endif

                        {{-- 4. Session Time --}}
                        <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Session Time (minutes)</label>
                            <input type="number" wire:model="session_time" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" min="0" max="1440">
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Minutes before the popup can be shown again to the same user after they dismiss it. 0 = show only once per session (uses localStorage).</p>
                        </div>

                        {{-- 5. Display Limit --}}
                        <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Display Limit (0 = unlimited)</label>
                            <input type="number" wire:model="display_limit" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" min="0">
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">The maximum number of times this popup will be shown to a user across all sessions. 0 means unlimited displays.</p>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">{{ $editing->exists ? 'Save' : 'Create Popup' }}</button>
                    <button type="button" wire:click="cancel" class="px-5 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-6 py-3">Name</th>
                    <th class="px-6 py-3">Style</th>
                    <th class="px-6 py-3">Trigger</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($popups as $popup)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-6 py-4 text-sm font-medium">
                            <button wire:click="preview({{ $popup->id }})" class="text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400 text-left">{{ $popup->name }}</button>
                        </td>
                        <td class="px-6 py-4 text-sm capitalize">{{ str_replace('_', ' ', $popup->style) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ str_replace('_', ' ', $popup->trigger_type) }}{{ $popup->trigger_type === 'on_load' ? ' (' . $popup->trigger_delay . 's)' : '' }}{{ $popup->trigger_type === 'on_scroll' ? ' ' . $popup->scroll_direction . ' ' . $popup->scroll_percent . '%' : '' }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $popup->status === 'active' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300' }}">{{ ucfirst($popup->status) }}</span>
                        </td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-2">
                            <button wire:click="edit({{ $popup->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Edit</button>
                            <button wire:click="delete({{ $popup->id }})" class="text-red-600 hover:text-red-800" onclick="return confirm('Delete this popup?')">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No popups found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $popups->links(data: ['scrollTo' => false]) }}</div>

    {{-- Preview Modal --}}
    @if ($previewPopup)
        <div class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" wire:key="preview-{{ $previewPopup->id }}">
            <div @click.away="$wire.closePreview()" class="relative w-full max-w-lg bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                <button wire:click="closePreview" class="absolute top-3 right-3 z-10 w-8 h-8 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors">&times;</button>

                @if ($previewPopup->image)
                    <div class="w-full h-48 overflow-hidden">
                        <img src="{{ Storage::url($previewPopup->image) }}" alt="{{ $previewPopup->name }}" class="w-full h-full object-cover">
                    </div>
                @endif

                <div class="p-6 text-center">
                    @if ($previewPopup->style === 'exit_website')
                        <div class="mx-auto w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </div>
                    @elseif ($previewPopup->style === 'advertisement')
                        <div class="mx-auto w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                    @elseif ($previewPopup->style === 'contact_form')
                        <div class="mx-auto w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        </div>
                    @else
                        <div class="mx-auto w-12 h-12 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    @endif

                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">{{ $previewPopup->name }}</h3>

                    @if ($previewPopup->description)
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">{{ $previewPopup->description }}</p>
                    @endif

                    @if ($previewPopup->button_text && $previewPopup->button_url)
                        <a href="{{ $previewPopup->button_url }}" target="_blank"
                           class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-white rounded-lg
                           {{ $previewPopup->style === 'exit_website' ? 'bg-red-600 hover:bg-red-700' : ($previewPopup->style === 'advertisement' ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-indigo-600 hover:bg-indigo-700') }}">
                            {{ $previewPopup->button_text }}
                        </a>
                    @endif

                    <div class="mt-4">
                        <button wire:click="closePreview" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">Dismiss</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
                            $refs.popPickerInput.files = dt.files;
                            $refs.popPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.popPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="popPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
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
