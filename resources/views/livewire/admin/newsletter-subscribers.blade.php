<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Newsletter Subscribers</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Manage everyone who opted in to receive your emails. Search and filter the list,
            unsubscribe members in bulk, or export your subscriber data as a CSV.
            Keep your list clean — a healthy list means better deliverability and engagement.
        </p>
    </div>

    <div class="flex items-center justify-between gap-4 mb-4 flex-wrap">
        <div class="flex items-center gap-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search email / name..."
                class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm w-64">
            <select wire:model.live="status" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            @if (collect($selected)->isNotEmpty())
                <button wire:click="bulkUnsubscribe" wire:confirm="Unsubscribe {{ count($selected) }} selected subscriber(s)?" class="px-3 py-1.5 text-xs bg-red-600 text-white rounded-lg hover:bg-red-700">
                    Unsubscribe ({{ count($selected) }})
                </button>
            @endif
            <a href="#" wire:click.prevent="exportCsv" class="px-3 py-1.5 text-xs bg-gray-800 dark:bg-gray-700 text-gray-100 rounded-lg hover:bg-gray-900">Export CSV</a>
            <span class="text-xs text-gray-500">{{ number_format($subscribers->total()) }} total</span>
        </div>
    </div>
    <p class="text-xs text-gray-500 mb-4">
        Tip: use the search box to find subscribers by email, first name, or last name, and the dropdown to filter by subscription status.
    </p>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                        <th class="p-3 w-8"></th>
                        <th class="p-3">Subscriber</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Source</th>
                        <th class="p-3">Subscribed</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($subscribers as $sub)
                        <tr wire:key="sub-{{ $sub->id }}">
                            <td class="p-3">
                                <input type="checkbox" value="{{ $sub->id }}" wire:model="selected" class="rounded border-gray-300 dark:border-gray-700">
                            </td>
                            <td class="p-3">
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $sub->email }}</p>
                                <p class="text-xs text-gray-500">{{ $sub->full_name ?: '—' }}</p>
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $sub->status === \App\Models\NewsletterSubscriber::STATUS_ACTIVE ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($sub->status === \App\Models\NewsletterSubscriber::STATUS_PENDING ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300' : ($sub->status === \App\Models\NewsletterSubscriber::STATUS_UNSUBSCRIBED ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-gray-100 text-gray-600')) }}">
                                    {{ $statuses[$sub->status] ?? ucfirst($sub->status) }}
                                </span>
                            </td>
                            <td class="p-3 text-gray-600 dark:text-gray-300">{{ $sub->source }}</td>
                            <td class="p-3 text-xs text-gray-500">{{ $sub->subscribed_at?->format('M d, Y') ?? '—' }}</td>
                            <td class="p-3">
                                @if ($sub->status === \App\Models\NewsletterSubscriber::STATUS_ACTIVE)
                                    <button wire:click="unsubscribe({{ $sub->id }})" wire:confirm="Unsubscribe {{ $sub->email }}?" class="text-xs text-red-600 hover:text-red-800">Unsubscribe</button>
                                @else
                                    <button wire:click="resubscribe({{ $sub->id }})" class="text-xs text-green-600 hover:text-green-800">Resubscribe</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-gray-500">No subscribers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-gray-200 dark:border-gray-800">
            {{ $subscribers->links() }}
        </div>
    </div>
</div>