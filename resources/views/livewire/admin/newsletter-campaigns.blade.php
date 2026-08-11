<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Email Campaigns</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Create, schedule, and send email broadcasts to your subscriber list. Track each campaign's
            performance — who received it, opened it, and clicked through — so you can refine your messaging.
            Filter by status below to stay on top of drafts, scheduled sends, and live campaigns.
        </p>
    </div>

    <div class="flex items-center justify-between gap-4 mb-4 flex-wrap">
        <select wire:model.live="status" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <a href="{{ route('newsletter.campaigns.create') }}" class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">New Campaign</a>
    </div>
    <p class="text-xs text-gray-500 mb-4">
        Tip: “Send now” is available on drafts and paused campaigns — it queues the send to the current audience. Pause is available on scheduled or in-progress sends.
    </p>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                        <th class="p-3">Campaign</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Audience</th>
                        <th class="p-3">Sent / Opened / Clicked</th>
                        <th class="p-3">Scheduled</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($campaigns as $c)
                        <tr wire:key="campaign-{{ $c->id }}">
                            <td class="p-3">
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $c->name }}</p>
                                <p class="text-xs text-gray-500">{{ $c->subject }}</p>
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $c->status === \App\Models\NewsletterCampaign::STATUS_SENT ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($c->status === \App\Models\NewsletterCampaign::STATUS_DRAFT ? 'bg-gray-100 text-gray-600' : ($c->status === \App\Models\NewsletterCampaign::STATUS_SCHEDULED ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : ($c->status === \App\Models\NewsletterCampaign::STATUS_FAILED ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300'))) }}">
                                    {{ $statuses[$c->status] ?? ucfirst($c->status) }}
                                </span>
                            </td>
                            <td class="p-3 text-gray-600 dark:text-gray-300">{{ number_format($c->recipient_count) }}</td>
                            <td class="p-3 text-xs text-gray-600 dark:text-gray-300">
                                {{ number_format($c->sent_count) }} / {{ number_format($c->opened_count) }} / {{ number_format($c->clicked_count) }}
                                <span class="text-gray-500">({{ $c->open_rate }}% open)</span>
                            </td>
                            <td class="p-3 text-xs text-gray-500">{{ $c->scheduled_at?->format('M d, Y H:i') ?? '—' }}</td>
                            <td class="p-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('newsletter.campaigns.edit', $c->id) }}" class="text-xs text-indigo-600 hover:text-indigo-800">Edit</a>
                                    @if ($c->status === \App\Models\NewsletterCampaign::STATUS_DRAFT || $c->status === \App\Models\NewsletterCampaign::STATUS_PAUSED)
                                        <button wire:click="sendNow({{ $c->id }})" class="text-xs text-green-600 hover:text-green-800">Send now</button>
                                    @endif
                                    @if ($c->status === \App\Models\NewsletterCampaign::STATUS_SCHEDULED || $c->status === \App\Models\NewsletterCampaign::STATUS_SENDING)
                                        <button wire:click="pause({{ $c->id }})" class="text-xs text-amber-600 hover:text-amber-800">Pause</button>
                                    @endif
                                    @if ($c->status === \App\Models\NewsletterCampaign::STATUS_PAUSED)
                                        <button wire:click="resume({{ $c->id }})" class="text-xs text-indigo-600 hover:text-indigo-800">Resume</button>
                                    @endif
                                    @if (!in_array($c->status, [\App\Models\NewsletterCampaign::STATUS_SENT, \App\Models\NewsletterCampaign::STATUS_FAILED]))
                                        <button wire:click="cancel({{ $c->id }})" wire:confirm="Cancel this campaign?" class="text-xs text-red-600 hover:text-red-800">Cancel</button>
                                    @endif
                                    <button wire:click="duplicate({{ $c->id }})" class="text-xs text-gray-500 hover:text-gray-700">Duplicate</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-gray-500">No campaigns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-gray-200 dark:border-gray-800">
            {{ $campaigns->links() }}
        </div>
    </div>
</div>