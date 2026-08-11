<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Payment Transactions</h1>

    <div class="flex flex-wrap gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by tx ID, authority, order, customer…" class="flex-1 min-w-[220px] px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
        <select wire:model.live="filterStatus" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All statuses</option>
            @foreach (['pending','processing','authorized','success','failed','cancelled','expired','refunded','partially_refunded','verification_failed','unknown'] as $s)
                <option value="{{ $s }}">{{ ucwords(str_replace('_', ' ', $s)) }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterGateway" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All gateways</option>
            @foreach ($gateways as $g)
                <option value="{{ $g }}">{{ $g }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">TX ID</th>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Gateway</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($transactions as $tx)
                    <tr class="text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 text-xs font-mono">{{ $tx->transaction_id ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $tx->order?->order_number }}</td>
                        <td class="px-4 py-3 capitalize">{{ $tx->gateway }}</td>
                        <td class="px-4 py-3">${{ number_format($tx->amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $tx->status === 'success' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : ($tx->status === 'failed' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400') }}">{{ $tx->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $tx->created_at->format('M d H:i') }}</td>
                        <td class="px-4 py-3 text-right"><button wire:click="view({{ $tx->id }})" class="text-indigo-600 hover:underline text-xs">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-gray-500">No transactions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links(data: ['scrollTo' => false]) }}

    {{-- Detail modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex justify-between sticky top-0 bg-white dark:bg-gray-900 z-10">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">Transaction {{ $viewing->transaction_id ?: $viewing->authority ?: $viewing->id }}</h3>
                        <p class="text-xs text-gray-500">Order {{ $viewing->order?->order_number }} · {{ $viewing->created_at->format('M d, Y H:i:s') }}</p>
                    </div>
                    <button wire:click="closeModal" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5 space-y-4 text-sm">
                    <div class="grid grid-cols-2 gap-3">
                        <div><span class="text-gray-500">Status</span><span class="ml-2 font-medium capitalize">{{ $viewing->status }}</span></div>
                        <div><span class="text-gray-500">Gateway</span><span class="ml-2 font-medium capitalize">{{ $viewing->gateway }}</span></div>
                        <div><span class="text-gray-500">Amount</span><span class="ml-2 font-medium">${{ number_format($viewing->amount, 2) }}</span></div>
                        <div><span class="text-gray-500">To bank</span><span class="ml-2 font-medium">${{ number_format($viewing->amount_sent_to_bank ?? 0, 2) }}</span></div>
                        <div><span class="text-gray-500">Authority</span><span class="ml-2 font-mono">{{ $viewing->authority ?: '—' }}</span></div>
                        <div><span class="text-gray-500">Gateway ref</span><span class="ml-2 font-mono">{{ $viewing->gateway_reference ?: '—' }}</span></div>
                        @if ($viewing->error_code)
                            <div class="col-span-2 text-red-600">Error: {{ $viewing->error_code }} — {{ $viewing->error_message }}</div>
                        @endif
                    </div>
                    @foreach (['request' => 'Request', 'response' => 'Response', 'callback_json' => 'Callback', 'verification_json' => 'Verification'] as $key => $label)
                        @if ($viewing->{$key})
                            <div>
                                <div class="text-xs font-semibold text-gray-500 uppercase mb-1">{{ $label }}</div>
                                <pre class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3 text-xs text-gray-600 dark:text-gray-400 overflow-x-auto">{{ json_encode($viewing->{$key}, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
