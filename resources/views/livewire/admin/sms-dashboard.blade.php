<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Sends</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($totalSends) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Today (Success / Failed)</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($todaySuccess) }} <span class="text-sm font-medium text-red-500">/ {{ number_format($todayFailed) }}</span></p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Failures</p>
            <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">{{ number_format($totalFailed) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Templates</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($totalTemplates) }}</p>
        </div>
    </div>

    {{-- Providers + credits --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Providers</h2>
                <button wire:click="refreshProviders" wire:loading.attr="disabled" class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700" wire:loading.class="opacity-50">
                    {{ $loadingCredit ? 'Refreshing...' : 'Refresh All Credits' }}
                </button>
            </div>
            <div class="space-y-3">
                @forelse ($providers as $provider)
                    <div class="flex items-center justify-between p-3 rounded-lg border border-gray-200 dark:border-gray-800">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $provider->name }}
                                @if ($provider->is_default) <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300">default</span> @endif
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $provider->driver }} · {{ $provider->is_active ? 'Active' : 'Inactive' }}</p>
                        </div>
                        <div class="text-right">
                            @php $credit = $creditResults[$provider->id] ?? ($provider->credit?->toArray() ?? null); @endphp
                            @if ($credit)
                                <p class="text-sm font-semibold {{ ($credit['low'] ?? false) ? 'text-amber-600' : 'text-gray-900 dark:text-gray-100' }}">
                                    {{ number_format($credit['balance'] ?? 0, 2) }} {{ $credit['currency'] ?? '' }}
                                </p>
                            @else
                                <p class="text-sm text-gray-400">No balance data</p>
                            @endif
                            <button wire:click="refreshProvider({{ $provider->id }})" wire:loading.attr="disabled" class="text-xs text-indigo-600 hover:text-indigo-800 mt-1">Refresh</button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No providers configured yet.</p>
                @endforelse
            </div>
            <p class="text-xs text-gray-500 mt-4">{{ $activeProviders }} active provider(s) · Drivers: {{ collect($drivers)->keys()->implode(', ') }}</p>
        </div>

        {{-- Recent logs --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Recent Activity</h2>
            <div class="space-y-2">
                @forelse ($recentLogs as $log)
                    <div class="flex items-center justify-between text-sm">
                        <div class="min-w-0">
                            <p class="text-gray-900 dark:text-gray-100 font-medium truncate">{{ $log->to }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $log->message }}</p>
                        </div>
                        <span class="flex-shrink-0 ml-2 px-2 py-0.5 rounded-full text-xs font-medium {{ $log->status === 'sent' || $log->status === 'delivered' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($log->status === 'failed' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-gray-100 text-gray-600') }}">{{ $log->status }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No messages sent yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent batches --}}
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mt-6">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Recent Batches</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                        <th class="pb-2">Batch</th>
                        <th class="pb-2">Provider</th>
                        <th class="pb-2">Total</th>
                        <th class="pb-2">Success</th>
                        <th class="pb-2">Failed</th>
                        <th class="pb-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($recentBatches as $batch)
                        <tr>
                            <td class="py-2 font-mono text-xs text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($batch->batch_id, 12) }}</td>
                            <td class="py-2 text-gray-700 dark:text-gray-300">{{ $batch->provider?->name ?? '—' }}</td>
                            <td class="py-2">{{ $batch->total }}</td>
                            <td class="py-2 text-green-600">{{ $batch->successful }}</td>
                            <td class="py-2 text-red-600">{{ $batch->failed }}</td>
                            <td class="py-2"><span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $batch->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-2 text-gray-500">No batches yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>