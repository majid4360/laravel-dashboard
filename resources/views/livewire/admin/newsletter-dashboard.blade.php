<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Newsletter Dashboard</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Overview of your email marketing performance — subscriber growth, deliverability, and campaign engagement at a glance.
            Use the sections below to monitor list health and jump straight into creating or reviewing campaigns.
        </p>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Subscribers</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($total) }}</p>
            <p class="text-xs text-green-600 mt-1">+{{ number_format($newThisMonth) }} this month</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Active Subscribers</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($subscribed) }}</p>
            <p class="text-xs text-red-600 mt-1">{{ number_format($unsubscribed) }} unsubscribed</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Campaigns Sent</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($sentCampaigns) }}</p>
            <p class="text-xs text-amber-600 mt-1">{{ number_format($scheduled) }} scheduled</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Avg. Open / Click</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ round((float) ($avgOpenRate ?? 0) * 100) }}%</p>
            <p class="text-xs text-indigo-600 mt-1">{{ round((float) ($avgClickRate ?? 0) * 100) }}% clicks</p>
        </div>
    </div>

    {{-- Status breakdown + recent campaigns --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Subscriber Status</h2>
            <div class="space-y-3">
                @foreach ([
                    ['label' => 'Subscribed', 'value' => $subscribed, 'color' => 'text-green-600'],
                    ['label' => 'Pending', 'value' => $pending, 'color' => 'text-amber-600'],
                    ['label' => 'Unsubscribed', 'value' => $unsubscribed, 'color' => 'text-red-600'],
                    ['label' => 'Bounced', 'value' => $bounced, 'color' => 'text-red-500'],
                ] as $row)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600 dark:text-gray-300">{{ $row['label'] }}</span>
                        <span class="text-sm font-semibold {{ $row['color'] }}">{{ number_format($row['value']) }}</span>
                    </div>
                    <div class="h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full">
                        <div class="h-1.5 rounded-full {{ $row['value'] > 0 && $total > 0 ? 'bg-indigo-500' : '' }}" style="width: {{ $total > 0 ? ($row['value'] / $total * 100) : 0 }}%"></div>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-500 mt-4">{{ number_format($totalSent) }} total emails sent · {{ $drafts }} drafts</p>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Recent Campaigns</h2>
                <a href="{{ route('newsletter.campaigns') }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all</a>
            </div>
            <div class="space-y-3">
                @forelse ($recentCampaigns as $c)
                    <div class="flex items-center justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">{{ $c->name }}</p>
                            <p class="text-xs text-gray-500">{{ number_format($c->recipient_count) }} recipients · {{ $c->status }}</p>
                        </div>
                        <span class="flex-shrink-0 ml-2 px-2 py-0.5 rounded-full text-xs font-medium {{ $c->status === 'sent' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($c->status === 'draft' ? 'bg-gray-100 text-gray-600' : 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300') }}">{{ ucfirst($c->status) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No campaigns yet. <a href="{{ route('newsletter.campaigns.create') }}" class="text-indigo-600">Create one</a>.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>