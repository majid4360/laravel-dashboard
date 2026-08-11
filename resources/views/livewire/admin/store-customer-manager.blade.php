<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, email, phone..." class="w-full sm:w-72 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Contact</th>
                    <th class="px-4 py-3">Orders</th>
                    <th class="px-4 py-3">Total Spent</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $customer->name }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $customer->email ?? '—' }}<br>{{ $customer->phone ?? '' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $customer->total_orders }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-indigo-600">${{ number_format((float) $customer->total_spent, 2) }}</td>
                        <td class="px-4 py-3"><span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $customer->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ ucfirst($customer->status) }}</span></td>
                        <td class="px-4 py-3 text-right"><button wire:click="viewCustomer({{ $customer->id }})" class="text-indigo-600 hover:text-indigo-900 text-sm">View</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-gray-500">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links(data: ['scrollTo' => false]) }}</div>

    @if ($viewing)
        <div class="fixed inset-0 z-[300] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-lg max-h-[90vh] overflow-y-auto">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $viewing->name }}</h3>
                        <p class="text-xs text-gray-500">Customer since {{ $viewing->created_at->format('M d, Y') }}</p>
                    </div>
                    <button wire:click="closeCustomer" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div><p class="text-xs text-gray-500">Email</p><p class="text-gray-800 dark:text-gray-200">{{ $viewing->email ?? '—' }}</p></div>
                        <div><p class="text-xs text-gray-500">Phone</p><p class="text-gray-800 dark:text-gray-200">{{ $viewing->phone ?? '—' }}</p></div>
                        <div><p class="text-xs text-gray-500">Loyalty Points</p><p class="text-gray-800 dark:text-gray-200">{{ $viewing->loyalty_points }}</p></div>
                        <div><p class="text-xs text-gray-500">Total Spent</p><p class="font-semibold text-indigo-600">${{ number_format($viewing->orders->sum('total'), 2) }}</p></div>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Recent Orders</p>
                        <div class="space-y-1">
                            @forelse ($viewing->orders->take(5) as $order)
                                <div class="flex justify-between text-sm"><span class="text-indigo-600">{{ $order->order_number }}</span><span class="text-gray-500">{{ $order->created_at->format('M d') }} · ${{ number_format($order->total, 2) }}</span></div>
                            @empty
                                <p class="text-sm text-gray-500">No orders.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Notes</label>
                        <textarea wire:model="notes" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="active">Active</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <button wire:click="saveCustomer" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>
