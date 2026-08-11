<div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        @php
            $cards = [
                ['label' => 'Daily Active Users', 'value' => $dau],
                ['label' => 'Monthly Active Users', 'value' => $mau],
                ['label' => 'Repeat Visitors', 'value' => $repeatVisitors],
                ['label' => 'Avg Sessions / User', 'value' => $avgSessionsPerUser],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Device Analytics</h2>
            <div class="space-y-4">
                @foreach (['Devices' => $devices, 'Operating Systems' => $os, 'Browsers' => $browsers, 'Countries' => $countries, 'Languages' => $languages, 'Screen Resolutions' => $resolutions] as $label => $rows)
                    <div>
                        <p class="text-xs font-medium text-gray-500 mb-1.5">{{ $label }}</p>
                        @if ($rows->count())
                            @foreach ($rows as $row)
                                <div class="flex items-center gap-2 text-xs mb-1">
                                    <span class="w-32 text-gray-600 dark:text-gray-400 truncate">{{ $row->device_type ?: $row->os ?: $row->browser ?: $row->country ?: $row->language ?: $row->screen_resolution }}</span>
                                    <div class="flex-1 h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $rows->max('c') ? $row->c / $rows->max('c') * 100 : 0 }}%"></div>
                                    </div>
                                    <span class="w-8 text-right text-gray-500">{{ $row->c }}</span>
                                </div>
                            @endforeach
                        @else
                            <p class="text-xs text-gray-400">No data yet.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Offline Analytics</h2>
                <div class="grid grid-cols-2 gap-3">
                    @php
                        $offline = [
                            ['Offline Visits', $offlineVisits],
                            ['Offline Orders (queued)', $offlineOrders],
                            ['Offline Page Views', $offlinePageViews],
                            ['Offline Searches', $offlineSearches],
                        ];
                    @endphp
                    @foreach ($offline as [$label, $value])
                        <div class="p-3 border border-gray-200 dark:border-gray-800 rounded-lg">
                            <p class="text-xs text-gray-500">{{ $label }}</p>
                            <p class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $value }}</p>
                        </div>
                    @endforeach
                </div>
                @if ($syncFailed > 0)
                    <p class="mt-3 text-xs text-red-600"><strong>{{ $syncFailed }}</strong> failed background synchronizations.</p>
                @else
                    <p class="mt-3 text-xs text-gray-500">No failed synchronizations.</p>
                @endif
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Event Log</h2>
                <div class="flex gap-2 mb-3">
                    <select wire:model.live="filterEvent" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="">All Events</option>
                        <option value="visit">Visit</option>
                        <option value="install">Install</option>
                        <option value="prompt_shown">Prompt Shown</option>
                        <option value="prompt_accepted">Prompt Accepted</option>
                        <option value="prompt_dismissed">Prompt Dismissed</option>
                        <option value="offline_visit">Offline Visit</option>
                        <option value="sync_failed">Sync Failed</option>
                        <option value="sync_success">Sync Success</option>
                    </select>
                    <select wire:model.live="filterDevice" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="">All Devices</option>
                        <option value="mobile">Mobile</option>
                        <option value="tablet">Tablet</option>
                        <option value="desktop">Desktop</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    @forelse ($events as $event)
                        <div class="flex items-center justify-between text-xs p-2 bg-gray-50 dark:bg-gray-800/50 rounded">
                            <span class="text-gray-700 dark:text-gray-300">{{ str_replace('_', ' ', ucfirst($event->event)) }}</span>
                            <span class="text-gray-500">{{ $event->c }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 text-center py-6">No events recorded yet.</p>
                    @endforelse
                </div>
                <div class="mt-3">{{ $events->links(data: ['scrollTo' => false]) }}</div>
            </div>
        </div>
    </div>
</div>
