<div>
    @if ($result)
        <div class="mb-4 p-3 {{ str_contains($result, 'successfully') ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300' }} text-sm rounded-lg">{{ $result }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-2 mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search subscribers..." class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 w-56">
        <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="disabled">Disabled</option>
        </select>
        <select wire:model.live="filterDevice" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Devices</option>
            <option value="mobile">Mobile</option>
            <option value="tablet">Tablet</option>
            <option value="desktop">Desktop</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Device</th>
                        <th class="px-4 py-3">OS / Browser</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Country</th>
                        <th class="px-4 py-3">Language</th>
                        <th class="px-4 py-3">Subscribed</th>
                        <th class="px-4 py-3">Last Active</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($subscribers as $sub)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">{{ $sub->user?->name ?? 'Guest' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->device_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->os ?? '—' }} / {{ $sub->browser ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ ucfirst($sub->device_type ?? 'unknown') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->country ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->language ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->subscribed_at?->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $sub->last_active_at?->diffForHumans() }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $sub->status === 'active' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($sub->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                                <button wire:click="view({{ $sub->id }})" class="text-indigo-600 hover:text-indigo-800">View</button>
                                <button wire:click="toggleStatus({{ $sub->id }})" class="ml-2 {{ $sub->status === 'active' ? 'text-amber-600 hover:text-amber-800' : 'text-green-600 hover:text-green-800' }}">{{ $sub->status === 'active' ? 'Disable' : 'Enable' }}</button>
                                <button wire:click="delete({{ $sub->id }})" class="ml-2 text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-12 text-center text-sm text-gray-500">No subscribers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $subscribers->links(data: ['scrollTo' => false]) }}</div>

    {{-- View modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="closeView"></div>
        <div class="fixed inset-y-0 right-0 z-[410] w-full max-w-md bg-white dark:bg-gray-900 shadow-2xl border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
            <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Subscriber Detail</h3>
                <button wire:click="closeView" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div class="p-5 space-y-4">
                <div class="grid grid-cols-2 gap-3 text-sm">
                    @php
                        $info = [
                            'Customer' => $viewing->user?->name ?? 'Guest',
                            'Device' => $viewing->device_name ?? '—',
                            'Browser' => $viewing->browser ?? '—',
                            'OS' => $viewing->os ?? '—',
                            'Type' => ucfirst($viewing->device_type ?? '—'),
                            'Country' => $viewing->country ?? '—',
                            'Language' => $viewing->language ?? '—',
                            'Status' => ucfirst($viewing->status),
                            'Subscribed' => $viewing->subscribed_at?->format('M d, Y H:i'),
                            'Last Active' => $viewing->last_active_at?->format('M d, Y H:i'),
                        ];
                    @endphp
                    @foreach ($info as $label => $value)
                        <div>
                            <p class="text-xs text-gray-400">{{ $label }}</p>
                            <p class="font-medium text-gray-800 dark:text-gray-200">{{ $value }}</p>
                        </div>
                    @endforeach
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-gray-500 mb-2">Preferences</h4>
                    @if ($viewing->preferences)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (\App\Models\PushPreference::KEYS as $key => $label)
                                <span class="text-[10px] px-2 py-0.5 rounded-full {{ $viewing->preferences->{$key} ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-500' }}">{{ $label }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-500">No preferences set.</p>
                    @endif
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-gray-500 mb-2">Recent Notifications ({{ $viewing->recipients->count() }})</h4>
                    <div class="space-y-1.5">
                        @forelse ($viewing->recipients->sortByDesc('created_at')->take(8) as $recipient)
                            <div class="text-xs flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-800/50 rounded">
                                <span class="truncate text-gray-700 dark:text-gray-300">{{ $recipient->notification?->title }}</span>
                                <span class="text-gray-400 ml-2">{{ $recipient->status }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">No notifications received.</p>
                        @endforelse
                    </div>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-800 pt-4">
                    <h4 class="text-xs font-semibold text-gray-500 mb-2">Send Test Notification</h4>
                    <div class="space-y-2">
                        <input type="text" wire:model="testTitle" placeholder="Title" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <textarea wire:model="testMessage" rows="2" placeholder="Message" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                        <button wire:click="sendTest({{ $viewing->id }})" class="w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Send Test</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
