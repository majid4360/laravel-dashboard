<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-4">
        <select wire:model.live="filterStatus" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Statuses</option>
            <option value="requested">Requested</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="refunded">Refunded</option>
            <option value="replaced">Replaced</option>
            <option value="store_credit">Store Credit</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Reason</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($returns as $return)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-indigo-600">{{ $return->order?->order_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $return->customer?->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $return->reason }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 capitalize">{{ str_replace('_', ' ', $return->status) }}</span></td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $return->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-right"><button wire:click="viewReturn({{ $return->id }})" class="text-indigo-600 hover:text-indigo-900 text-sm">View</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No returns.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $returns->links(data: ['scrollTo' => false]) }}</div>

    @if ($viewing)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Return #{{ $viewing->id }}</h3>
                    <button wire:click="closeReturn" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Order</span><span class="text-indigo-600">{{ $viewing->order?->order_number }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Customer</span><span>{{ $viewing->customer?->name }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Reason</span><span>{{ $viewing->reason }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Details</span><span>{{ $viewing->details ?? '—' }}</span></div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="requested">Requested</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="refunded">Refunded</option>
                            <option value="replaced">Replaced</option>
                            <option value="store_credit">Store Credit</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Refund Type</label>
                            <select wire:model="refundType" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                <option value="refund">Refund</option>
                                <option value="replacement">Replacement</option>
                                <option value="store_credit">Store Credit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Refund Amount</label>
                            <input type="number" step="0.01" wire:model="refundAmount" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Admin Note</label>
                        <textarea wire:model="adminNote" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <button wire:click="updateReturn" class="w-full px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Update Return</button>
                </div>
            </div>
        </div>
    @endif
</div>
