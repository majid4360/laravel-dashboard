<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Content --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Notification Content</h2>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Use Template</label>
                <select wire:model.live="templateId" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">— Start from scratch —</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
                @if ($templateId)
                    <button wire:click="loadTemplate({{ $templateId }})" class="mt-1 text-xs text-indigo-600 hover:underline">Load template content</button>
                @endif
            </div>

            <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title *</label><input type="text" wire:model="title" placeholder="Notification title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message *</label><textarea wire:model="message" rows="4" placeholder="Notification message" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
            <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Image</label><input type="text" wire:model="image" placeholder="Image URL or path" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Icon</label><input type="text" wire:model="icon" placeholder="Icon URL" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Badge</label><input type="text" wire:model="badge" placeholder="Badge URL" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">URL</label><input type="text" wire:model="url" placeholder="/" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Action Buttons</label>
                <div class="space-y-2">
                    @foreach ($buttons as $index => $btn)
                        <div class="flex items-center gap-2">
                            <input type="text" wire:model="buttons.{{ $index }}.label" placeholder="Label" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <input type="text" wire:model="buttons.{{ $index }}.url" placeholder="URL" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <button wire:click="removeButton({{ $index }})" class="text-red-500 hover:text-red-700">&times;</button>
                        </div>
                    @endforeach
                </div>
                <button wire:click="addButton" class="mt-2 text-sm text-indigo-600 hover:underline">+ Add Button</button>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Priority</label>
                    <select wire:model="priority" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($priorities as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">TTL (seconds)</label><input type="number" wire:model="ttl" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>
        </div>

        {{-- Target + Schedule --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Target Audience</h2>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Audience</label>
                    <select wire:model.live="target" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @foreach ($targets as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($target === 'by_role')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Roles</label>
                        <div class="space-y-1.5">
                            @foreach ($roles as $role)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                    <input type="checkbox" wire:model="selectedRoles" value="{{ $role->slug }}" class="rounded border-gray-300 text-indigo-600"> {{ $role->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($target === 'selected_customers')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customers</label>
                        <select wire:model="selectedUsers" multiple class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 min-h-24">
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($target === 'by_country')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Country</label>
                        <select wire:model="country" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">— Select —</option>
                            @foreach ($countries as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($target === 'by_language')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Language</label>
                        <select wire:model="language" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">— Select —</option>
                            @foreach ($languages as $lang)
                                <option value="{{ $lang }}">{{ $lang }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($target === 'by_device')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Device Type</label>
                        <select wire:model="deviceType" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">— Select —</option>
                            <option value="mobile">Mobile</option>
                            <option value="tablet">Tablet</option>
                            <option value="desktop">Desktop</option>
                        </select>
                    </div>
                @endif

                @if ($target === 'by_preference')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Require all preferences</label>
                        <div class="space-y-1.5">
                            @foreach ($preferenceLabels as $key => $label)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                    <input type="checkbox" wire:model="preferenceKeys" value="{{ $key }}" class="rounded border-gray-300 text-indigo-600"> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Schedule</h2>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">When to send</label>
                    <select wire:model.live="scheduleType" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="immediate">Immediately</option>
                        <option value="specific_date">Specific Date</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                @if ($scheduleType === 'specific_date')
                    <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date &amp; Time</label><input type="datetime-local" wire:model="scheduledAt" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                @endif
            </div>

            <button wire:click="send" class="w-full px-4 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700">
                {{ $scheduleType === 'immediate' ? 'Send Notification' : 'Schedule Notification' }}
            </button>
        </div>
    </div>
</div>
