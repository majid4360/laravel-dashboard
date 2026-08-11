<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-2 mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search notifications..." class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 w-56">
        <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Statuses</option>
            <option value="sent">Sent</option>
            <option value="scheduled">Scheduled</option>
            <option value="draft">Draft</option>
            <option value="failed">Failed</option>
        </select>
        <select wire:model.live="filterType" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Types</option>
            <option value="manual">Manual</option>
            <option value="automated">Automated</option>
            <option value="test">Test</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Recipients</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Click Rate</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($notifications as $notification)
                        @php
                            $stats = $notification->stats ?? [];
                            $clickRate = ($stats['click_rate'] ?? 0) ?: 0;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $notification->title }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $notification->recipients_count }}</td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ ucfirst($notification->send_type) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $notification->status === 'sent' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($notification->status === 'scheduled' ? 'bg-blue-100 text-blue-700' : ($notification->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600')) }}">{{ ucfirst($notification->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ ($notification->sent_at ?? $notification->scheduled_at ?? $notification->created_at)?->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $clickRate }}%</td>
                            <td class="px-4 py-3 text-right text-xs whitespace-nowrap">
                                <button wire:click="view({{ $notification->id }})" class="text-indigo-600 hover:text-indigo-800">View</button>
                                @if ($notification->status === 'sent')
                                    <button wire:click="resend({{ $notification->id }})" class="ml-2 text-amber-600 hover:text-amber-800">Retry Failed</button>
                                @endif
                                <button wire:click="delete({{ $notification->id }})" class="ml-2 text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No notifications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $notifications->links(data: ['scrollTo' => false]) }}</div>

    {{-- View modal --}}
    @if ($viewing)
        @php
            $stats = $viewing->stats ?? [];
            $delivered = $stats['delivered'] ?? 0;
            $opened = $stats['opened'] ?? 0;
            $clicked = $stats['clicked'] ?? 0;
        @endphp
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="closeView"></div>
        <div class="fixed inset-y-0 right-0 z-[410] w-full max-w-2xl bg-white dark:bg-gray-900 shadow-2xl border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
            <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Notification Analytics</h3>
                <button wire:click="closeView" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div class="p-5 space-y-5">
                <div>
                    <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $viewing->title }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ $viewing->message }}</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @php
                        $metricCards = [
                            ['label' => 'Recipients', 'value' => $stats['total'] ?? $viewing->recipients->count()],
                            ['label' => 'Delivered', 'value' => $delivered],
                            ['label' => 'Opened', 'value' => $opened],
                            ['label' => 'Clicked', 'value' => $clicked],
                        ];
                    @endphp
                    @foreach ($metricCards as $card)
                        <div class="p-3 border border-gray-200 dark:border-gray-800 rounded-lg">
                            <p class="text-xs text-gray-500">{{ $card['label'] }}</p>
                            <p class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $card['value'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-gray-500 mb-2">Recipient Statuses</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-400">
                                    <th class="py-1.5">Subscriber</th>
                                    <th class="py-1.5">Status</th>
                                    <th class="py-1.5">Delivered</th>
                                    <th class="py-1.5">Opened</th>
                                    <th class="py-1.5">Clicked</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($viewing->recipients->take(20) as $recipient)
                                    <tr>
                                        <td class="py-2 text-gray-700 dark:text-gray-300">{{ $recipient->subscriber?->user?->name ?? $recipient->subscriber?->device_name ?? 'Subscriber #' . $recipient->subscriber_id }}</td>
                                        <td class="py-2"><span class="px-2 py-0.5 rounded-full text-xs {{ $recipient->status === 'delivered' || $recipient->status === 'clicked' || $recipient->status === 'opened' ? 'bg-green-100 dark:bg-green-900/30 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $recipient->status }}</span></td>
                                        <td class="py-2 text-gray-600">{{ $recipient->delivered_at?->format('M d H:i') ?? '—' }}</td>
                                        <td class="py-2 text-gray-600">{{ $recipient->opened_at?->format('M d H:i') ?? '—' }}</td>
                                        <td class="py-2 text-gray-600">{{ $recipient->clicked_at?->format('M d H:i') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-gray-500">No recipients recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
