<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-1">
            <nav class="space-y-1">
                @php $tabs = ['working_hours' => 'Working Hours', 'breaks' => 'Break Times', 'holidays' => 'Holidays', 'booking_rules' => 'Booking Rules', 'google' => 'Google Calendar']; @endphp
                @foreach ($tabs as $key => $label)
                    <button wire:click="setTab('{{ $key }}')" class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-lg transition-colors {{ $activeTab === $key ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}">{{ $label }}</button>
                @endforeach
            </nav>
        </div>

        <div class="lg:col-span-3 space-y-4">
            @if ($activeTab === 'working_hours')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-3">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Working Hours</h2>
                    @php $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; @endphp
                    @foreach ($workingHours as $index => $wh)
                        <div class="flex flex-wrap items-center gap-3 border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                            <div class="w-28 text-sm font-medium text-gray-800 dark:text-gray-200">{{ $days[$wh['day_of_week']] }}</div>
                            <label class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="workingHours.{{ $index }}.is_open" class="rounded border-gray-300 text-indigo-600"> Open</label>
                            @if ($wh['is_open'])
                                <input type="time" wire:model="workingHours.{{ $index }}.open_time" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                <span class="text-gray-400">to</span>
                                <input type="time" wire:model="workingHours.{{ $index }}.close_time" class="px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            @endif
                        </div>
                    @endforeach
                    <button wire:click="saveWorkingHours" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Working Hours</button>
                </div>
            @endif

            @if ($activeTab === 'breaks')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Break / Blocked Times</h2>
                        <button wire:click="addBlockedTime" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Block</button>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Examples: lunch break, vacation, meeting, maintenance.</p>
                    @forelse ($blockedTimes as $index => $bt)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Block #{{ $index + 1 }}</span>
                                <button wire:click="removeBlockedTime({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="text" wire:model="blockedTimes.{{ $index }}.title" placeholder="Title (e.g. Lunch)" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                <label class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="blockedTimes.{{ $index }}.is_recurring" class="rounded border-gray-300 text-indigo-600"> Recurring weekly</label>
                                <input type="time" wire:model="blockedTimes.{{ $index }}.start_time" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                <input type="time" wire:model="blockedTimes.{{ $index }}.end_time" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                @if ($bt['is_recurring'])
                                    <select wire:model="blockedTimes.{{ $index }}.day_of_week" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        <option value="">Select day...</option>
                                        @foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $di => $dn)
                                            <option value="{{ $di }}">{{ $dn }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="date" wire:model="blockedTimes.{{ $index }}.date" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No blocked times yet.</p>
                    @endforelse
                    <button wire:click="saveBlockedTimes" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Blocks</button>
                </div>
            @endif

            @if ($activeTab === 'holidays')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Holidays</h2>
                        <button wire:click="addHoliday" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Holiday</button>
                    </div>
                    @forelse ($holidays as $index => $h)
                        <div class="flex flex-wrap items-center gap-3 border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                            <input type="text" wire:model="holidays.{{ $index }}.name" placeholder="Holiday name" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200 flex-1">
                            <input type="date" wire:model="holidays.{{ $index }}.date" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                            <label class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" wire:model="holidays.{{ $index }}.is_recurring" class="rounded border-gray-300 text-indigo-600"> Yearly</label>
                            <button wire:click="removeHoliday({{ $index }})" class="text-red-600 hover:text-red-800 text-sm">Remove</button>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No holidays yet.</p>
                    @endforelse
                    <button wire:click="saveHolidays" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Holidays</button>
                </div>
            @endif

            @if ($activeTab === 'booking_rules')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Booking Rules</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Appointment Interval (min)</label>
                            <select wire:model="settings.appointment_interval" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="15">15 min</option><option value="30">30 min</option><option value="45">45 min</option><option value="60">60 min</option>
                            </select></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Bookings / Day</label><input type="number" wire:model="settings.max_bookings_per_day" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Bookings / Slot</label><input type="number" wire:model="settings.max_bookings_per_slot" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Minimum Booking Notice (min)</label><input type="number" wire:model="settings.min_booking_notice" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Future Booking (days)</label><input type="number" wire:model="settings.max_future_booking_days" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Max Appointments / Customer</label><input type="number" wire:model="settings.max_appointments_per_customer" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.auto_confirm" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['auto_confirm'] ?? '0') === '1' ? 'checked' : '' }}> Auto-confirm bookings</label>
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="settings.require_approval" value="1" class="rounded border-gray-300 text-indigo-600" {{ ($settings['require_approval'] ?? '0') === '1' ? 'checked' : '' }}> Require approval</label>
                    </div>
                    <button wire:click="saveSettings" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Rules</button>
                </div>
            @endif

            @if ($activeTab === 'google')
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Google Calendar Integration</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Google Client ID</label><input type="text" wire:model="settings.google_client_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Google Client Secret</label><input type="text" wire:model="settings.google_client_secret" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Redirect URL</label><input type="text" wire:model="settings.google_redirect_url" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Calendar ID</label><input type="text" wire:model="settings.google_calendar_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sync Direction</label>
                            <select wire:model="settings.google_sync_direction" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="one_way">One Way (Laravel → Google)</option>
                                <option value="two_way">Two Way (Laravel ↔ Google)</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button wire:click="saveSettings" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save Google Settings</button>
                        <button class="px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700">Connect</button>
                        <button class="px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700">Disconnect</button>
                        <button class="px-4 py-2 bg-gray-600 text-white text-sm rounded-lg hover:bg-gray-700">Test Connection</button>
                        <button class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700">Sync Now</button>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Status: {{ ($settings['google_connected'] ?? '0') === '1' ? 'Connected' : 'Not Connected' }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
