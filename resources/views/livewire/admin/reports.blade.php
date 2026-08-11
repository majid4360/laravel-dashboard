<div class="space-y-6">
    @if (session()->has('message'))
        <div class="p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Controls --}}
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Period</label>
            <select wire:model.live="period" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                @foreach ($periods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if ($this->period === 'custom')
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                <input type="date" wire:model.live="fromDate" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                <input type="date" wire:model.live="toDate" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
        @endif
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Order status</label>
            <select wire:model.live="statusFilter" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <option value="">All statuses</option>
                @foreach ($statusBreakdown as $s)
                    <option value="{{ $s['status'] }}">{{ ucwords(str_replace('_', ' ', $s['status'])) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Trend granularity</label>
            <select wire:model.live="granularity" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <option value="daily">Daily</option>
                <option value="month">Monthly</option>
            </select>
        </div>
        <a href="{{ $this->exportUrl() }}" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Export CSV</a>
    </div>

    @php
        $o = $this->overview;
        $pill = fn ($pct) => $pct === null
            ? '<span class="text-xs font-medium text-indigo-500">new</span>'
            : '<span class="inline-flex items-center gap-1 text-xs font-medium ' . ($pct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400') . '">' . ($pct >= 0 ? '↑' : '↓') . ' ' . abs($pct) . '%</span>';
    @endphp

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Revenue</div>
            <div class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($o['revenue'], 2) }}</div>
            <div class="mt-1">{!! $pill($o['revenue_pct']) !!} <span class="text-xs text-gray-400">vs prev</span></div>
            <div class="mt-2 text-[11px] text-gray-500 space-y-0.5">
                <div class="flex justify-between"><span>Net</span><span>${{ number_format($o['net'], 2) }}</span></div>
                <div class="flex justify-between"><span>Discounts</span><span>- ${{ number_format($o['discount'], 2) }}</span></div>
                <div class="flex justify-between"><span>Shipping</span><span>${{ number_format($o['shipping'], 2) }}</span></div>
                <div class="flex justify-between"><span>Tax</span><span>${{ number_format($o['tax'], 2) }}</span></div>
                <div class="flex justify-between text-red-500"><span>Refunds</span><span>- ${{ number_format($o['refunds'], 2) }}</span></div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Orders</div>
            <div class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($o['orders']) }}</div>
            <div class="mt-1">{!! $pill($o['orders_pct']) !!} <span class="text-xs text-gray-400">vs prev</span></div>
            <div class="mt-2 text-[11px] text-gray-500 space-y-0.5">
                <div class="flex justify-between"><span>Completed</span><span>{{ number_format($o['completed']) }}</span></div>
                <div class="flex justify-between"><span>Pending</span><span>{{ number_format($o['pending']) }}</span></div>
                <div class="flex justify-between"><span>Cancelled</span><span>{{ number_format($o['cancelled']) }}</span></div>
                <div class="flex justify-between"><span>Refunded</span><span>{{ number_format($o['refunded']) }}</span></div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Customers</div>
            <div class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ number_format($o['customers']) }}</div>
            <div class="mt-1">{!! $pill($o['customers_pct']) !!} <span class="text-xs text-gray-400">vs prev</span></div>
            <div class="mt-2 text-[11px] text-gray-500 space-y-0.5">
                <div class="flex justify-between"><span>New</span><span>{{ number_format($o['new_customers']) }}</span></div>
                <div class="flex justify-between"><span>Returning</span><span>{{ number_format($o['returning_customers']) }}</span></div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Avg Order Value</div>
            <div class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">${{ number_format($o['aov'], 2) }}</div>
            <div class="mt-1">{!! $pill($o['aov_pct']) !!} <span class="text-xs text-gray-400">vs prev</span></div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <div class="text-xs text-gray-500 uppercase">Conversion</div>
            <div class="text-xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $o['conversion'] }}%</div>
            <div class="mt-1">{!! $pill($o['conversion_pct']) !!} <span class="text-xs text-gray-400">vs prev</span></div>
            <div class="mt-2 text-[11px] text-gray-500">Orders / {{ number_format($o['visitors']) }} visitors</div>
        </div>
    </div>

    {{-- Target + charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-gray-100 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="rounded-2xl bg-white px-5 pb-11 pt-5 shadow-sm dark:bg-gray-900 sm:px-6 sm:pt-6">
                <div class="flex justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Monthly Target</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Average of your monthly sales total (last 12 months)
                        </p>
                    </div>

                    {{-- Dropdown menu --}}
                    <div x-data="{ openDropDown: false }" class="relative h-fit">
                        <button
                            @click="openDropDown = !openDropDown"
                            :class="openDropDown ? 'text-gray-700 dark:text-white' : 'text-gray-400 hover:text-gray-700 dark:hover:text-white'"
                            class="text-gray-400 hover:text-gray-700 dark:hover:text-white"
                            aria-label="Target options"
                        >
                            <svg class="fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M10.2441 6C10.2441 5.0335 11.0276 4.25 11.9941 4.25H12.0041C12.9706 4.25 13.7541 5.0335 13.7541 6C13.7541 6.9665 12.9706 7.75 12.0041 7.75H11.9941C11.0276 7.75 10.2441 6.9665 10.2441 6ZM10.2441 18C10.2441 17.0335 11.0276 16.25 11.9941 16.25H12.0041C12.9706 16.25 13.7541 17.0335 13.7541 18C13.7541 18.9665 12.9706 19.75 12.0041 19.75H11.9941C11.0276 19.75 10.2441 18.9665 10.2441 18ZM11.9941 10.25C11.0276 10.25 10.2441 11.0335 10.2441 12C10.2441 12.9665 11.0276 13.75 11.9941 13.75H12.0041C12.9706 13.75 13.7541 12.9665 13.7541 12C13.7541 11.0335 12.9706 10.25 12.0041 10.25H11.9941Z" fill=""></path>
                            </svg>
                        </button>

                        <div
                            x-show="openDropDown"
                            @click.outside="openDropDown = false"
                            class="absolute right-0 top-full z-40 mt-1 w-40 space-y-1 rounded-2xl border border-gray-200 bg-white p-2 shadow-lg dark:border-gray-800 dark:bg-gray-900"
                            style="display: none;"
                        >
                            <button class="flex w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                                View More
                            </button>
                            <button class="flex w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300">
                                Delete
                            </button>
                        </div>
                    </div>
                    {{-- End dropdown menu --}}
                </div>

                @php($t = $this->targetInfo['today_pct'] ?? null)

                <div class="relative max-h-[195px]">
                    <div id="targetChart" class="h-full" style="min-height: 229px;"></div>
                    @if ($t !== null)
                        <span class="absolute left-1/2 top-[85%] -translate-x-1/2 -translate-y-[85%] rounded-full px-3 py-1 text-xs font-medium {{ $t >= 0 ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' }}">
                            {{ $t >= 0 ? '+' : '' }}{{ $t }}%
                        </span>
                    @endif
                </div>
                <p class="mx-auto mt-1.5 w-full max-w-[380px] text-center text-sm text-gray-500 sm:text-base">
                    @if ($t === null)
                        You earned ${{ number_format($this->targetInfo['today'], 0) }} today.
                    @elseif ($t >= 0)
                        You earn ${{ number_format($this->targetInfo['today'], 0) }} today, it's {{ $t }}% higher than yesterday. Keep up your good work!
                    @else
                        You earn ${{ number_format($this->targetInfo['today'], 0) }} today, it's {{ abs($t) }}% lower than yesterday.
                    @endif
                </p>
            </div>

            @php($monthPct = $o['revenue_pct'] ?? null)

            <div class="flex flex-wrap items-center justify-center gap-5 px-6 py-3.5 sm:gap-8 sm:py-5">
                <div>
                    <p class="mb-1 text-center text-xs text-gray-500 dark:text-gray-400 sm:text-sm">Target</p>
                    <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                        ${{ number_format($this->targetInfo['target'], 0) }}
                    </p>
                </div>

                <div class="h-7 w-px bg-gray-200 dark:bg-gray-800"></div>

                <div>
                    <p class="mb-1 text-center text-xs text-gray-500 dark:text-gray-400 sm:text-sm">Revenue</p>
                    <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                        ${{ number_format($this->targetInfo['current'], 0) }}
                        @if ($monthPct !== null)
                            @if ($monthPct >= 0)
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M7.60141 2.33683C7.73885 2.18084 7.9401 2.08243 8.16435 2.08243C8.16475 2.08243 8.16516 2.08243 8.16556 2.08243C8.35773 2.08219 8.54998 2.15535 8.69664 2.30191L12.6968 6.29924C12.9898 6.59203 12.9899 7.0669 12.6971 7.3599C12.4044 7.6529 11.9295 7.65306 11.6365 7.36027L8.91435 4.64004L8.91435 13.5C8.91435 13.9142 8.57856 14.25 8.16435 14.25C7.75013 14.25 7.41435 13.9142 7.41435 13.5L7.41435 4.64442L4.69679 7.36025C4.4038 7.65305 3.92893 7.6529 3.63613 7.35992C3.34333 7.06693 3.34348 6.59206 3.63646 6.29926L7.60141 2.33683Z" fill="#039855"></path>
                                </svg>
                            @else
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M7.26816 13.6632C7.4056 13.8192 7.60686 13.9176 7.8311 13.9176C7.83148 13.9176 7.83187 13.9176 7.83226 13.9176C8.02445 13.9178 8.21671 13.8447 8.36339 13.6981L12.3635 9.70076C12.6565 9.40797 12.6567 8.9331 12.3639 8.6401C12.0711 8.34711 11.5962 8.34694 11.3032 8.63973L8.5811 11.36L8.5811 2.5C8.5811 2.08579 8.24531 1.75 7.8311 1.75C7.41688 1.75 7.0811 2.08579 7.0811 2.5L7.0811 11.3556L4.36354 8.63975C4.07055 8.34695 3.59568 8.3471 3.30288 8.64009C3.01008 8.93307 3.01023 9.40794 3.30321 9.70075L7.26816 13.6632Z" fill="#D92D20"></path>
                                </svg>
                            @endif
                        @endif
                    </p>
                </div>

                <div class="h-7 w-px bg-gray-200 dark:bg-gray-800"></div>

                <div>
                    <p class="mb-1 text-center text-xs text-gray-500 dark:text-gray-400 sm:text-sm">Today</p>
                    <p class="flex items-center justify-center gap-1 text-base font-semibold text-gray-800 dark:text-white/90 sm:text-lg">
                        ${{ number_format($this->targetInfo['today'], 0) }}
                        @if ($t !== null)
                            @if ($t >= 0)
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M7.60141 2.33683C7.73885 2.18084 7.9401 2.08243 8.16435 2.08243C8.16475 2.08243 8.16516 2.08243 8.16556 2.08243C8.35773 2.08219 8.54998 2.15535 8.69664 2.30191L12.6968 6.29924C12.9898 6.59203 12.9899 7.0669 12.6971 7.3599C12.4044 7.6529 11.9295 7.65306 11.6365 7.36027L8.91435 4.64004L8.91435 13.5C8.91435 13.9142 8.57856 14.25 8.16435 14.25C7.75013 14.25 7.41435 13.9142 7.41435 13.5L7.41435 4.64442L4.69679 7.36025C4.4038 7.65305 3.92893 7.6529 3.63613 7.35992C3.34333 7.06693 3.34348 6.59206 3.63646 6.29926L7.60141 2.33683Z" fill="#039855"></path>
                                </svg>
                            @else
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M7.26816 13.6632C7.4056 13.8192 7.60686 13.9176 7.8311 13.9176C7.83148 13.9176 7.83187 13.9176 7.83226 13.9176C8.02445 13.9178 8.21671 13.8447 8.36339 13.6981L12.3635 9.70076C12.6565 9.40797 12.6567 8.9331 12.3639 8.6401C12.0711 8.34711 11.5962 8.34694 11.3032 8.63973L8.5811 11.36L8.5811 2.5C8.5811 2.08579 8.24531 1.75 7.8311 1.75C7.41688 1.75 7.0811 2.08579 7.0811 2.5L7.0811 11.3556L4.36354 8.63975C4.07055 8.34695 3.59568 8.3471 3.30288 8.64009C3.01008 8.93307 3.01023 9.40794 3.30321 9.70075L7.26816 13.6632Z" fill="#D92D20"></path>
                                </svg>
                            @endif
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Sales trend <span class="text-gray-400">({{ $granularity }})</span></h2>
            </div>
            <div id="trendChart" class="h-64"></div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Revenue vs orders <span class="text-gray-400">(last 13 months)</span></h2>
        <div id="monthlyChart" class="h-64"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Order status --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Orders by status</div>
            <div id="statusChart" class="h-56"></div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($statusBreakdown as $s)
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-2 capitalize">{{ str_replace('_', ' ', $s['status']) }}</td>
                            <td class="px-4 py-2 text-right">{{ $s['total'] }}</td>
                            <td class="px-4 py-2 text-right text-gray-500">${{ number_format($s['revenue'], 2) }}</td>
                            <td class="px-4 py-2 text-right"><a href="{{ route('store.orders', ['filterStatus' => $s['status']]) }}" class="text-xs text-indigo-600 hover:underline">View →</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Top products --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Top products</div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-2">Product</th><th class="px-4 py-2 text-right">Units</th><th class="px-4 py-2 text-right">Orders</th><th class="px-4 py-2 text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($topProducts as $tp)
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-2">{{ $tp['product']['name'] ?? '#' . $tp['product_id'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($tp['units']) }}</td>
                            <td class="px-4 py-2 text-right">{{ $tp['orders'] }}</td>
                            <td class="px-4 py-2 text-right">${{ number_format($tp['revenue'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">No sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Category --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Sales by category</h3>
            @forelse ($categories as $cat)
                <div class="mb-3">
                    <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400 mb-1"><span>{{ $cat['name'] }}</span><span>{{ $cat['pct'] }}% · ${{ number_format($cat['revenue'], 0) }}</span></div>
                    <div class="h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden"><div class="h-full bg-indigo-500 rounded-full" style="width: {{ $cat['pct'] }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No sales yet.</p>
            @endforelse
        </div>

        {{-- Payments --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Payments</div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($payments as $p)
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-2 capitalize">{{ $p['payment_method'] ?? '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ $p['orders'] }}</td>
                            <td class="px-4 py-2 text-right">${{ number_format($p['revenue'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Shipping --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Shipping methods</div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($shipping as $s)
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-2 capitalize">{{ $s['shipping_method'] ?? '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ $s['orders'] }}</td>
                            <td class="px-4 py-2 text-right">${{ number_format($s['revenue'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom summaries --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Customers</h3>
            <div class="text-xs text-gray-500 space-y-1">
                <div class="flex justify-between"><span>Total</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($customers['total']) }}</span></div>
                <div class="flex justify-between"><span>New (period)</span><span>{{ number_format($customers['new']) }}</span></div>
                <div class="flex justify-between"><span>Returning</span><span>{{ number_format($customers['returning']) }}</span></div>
                <div class="flex justify-between"><span>Avg orders</span><span>{{ $customers['avg_orders'] }}</span></div>
                <div class="flex justify-between"><span>Avg spend</span><span>${{ number_format($customers['avg_spend'], 2) }}</span></div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Inventory</h3>
            <div class="text-xs text-gray-500 space-y-1">
                <div class="flex justify-between"><span>Products</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($inventory['products']) }}</span></div>
                <div class="flex justify-between"><span>Total stock</span><span>{{ number_format($inventory['total_stock']) }}</span></div>
                <div class="flex justify-between text-amber-600"><span>Low stock</span><span>{{ $inventory['low_stock'] }}</span></div>
                <div class="flex justify-between text-red-600"><span>Out of stock</span><span>{{ $inventory['out_of_stock'] }}</span></div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Reviews</h3>
            <div class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $reviews['average'] }} <span class="text-sm text-gray-400">/ 5</span></div>
            <div class="text-xs text-gray-500 mt-1">{{ number_format($reviews['count']) }} approved · {{ number_format($reviews['pending']) }} pending</div>
            <div class="mt-2 space-y-1 text-xs text-gray-500">
                @foreach ($reviews['distribution'] as $star => $count)
                    <div class="flex justify-between"><span>{{ $star }}★</span><span>{{ $count }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Coupons</h3>
            @forelse ($coupons as $c)
                <div class="text-xs text-gray-600 dark:text-gray-400 flex justify-between py-1 border-b border-gray-100 dark:border-gray-800 last:border-0">
                    <span class="font-medium">{{ $c['code'] }}</span>
                    <span>{{ $c['used'] }}{{ $c['limit'] ? ' / ' . $c['limit'] : '' }} uses</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No coupons used.</p>
            @endforelse
        </div>
    </div>

    {{-- Traffic --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-4">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Traffic</h3>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Unique visitors</div><div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ number_format($this->traffic['visitors']) }}</div></div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Pageviews</div><div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ number_format($this->traffic['views']) }}</div></div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Pages / visitor</div><div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $this->traffic['avg_pages'] }}</div></div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Conversion</div><div class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $this->traffic['conversion'] }}%</div></div>
            </div>
            <div class="mt-3 text-xs text-gray-500 space-y-1">
                @foreach ($this->traffic['devices'] as $d)
                    <div class="flex justify-between"><span class="capitalize">{{ $d['device'] }}</span><span>{{ number_format($d['views']) }} views</span></div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 text-sm font-semibold text-gray-900 dark:text-gray-100">Top pages <span class="text-gray-400">(by views)</span></div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-2">Path</th><th class="px-4 py-2 text-right">Views</th><th class="px-4 py-2 text-right">Visitors</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($this->traffic['topPages'] as $pg)
                        <tr class="text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-2 truncate max-w-xs">{{ $pg['path'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($pg['views']) }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($pg['visitors']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">No tracked visits in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Finance --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Finance</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Gross revenue</span><span class="font-medium">${{ number_format($this->finance['revenue'], 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Net revenue</span><span class="font-medium">${{ number_format($this->finance['net'], 2) }}</span></div>
                <div class="flex justify-between text-red-500"><span>Refunds</span><span>-${{ number_format($this->finance['refunds'], 2) }}</span></div>
                <div class="flex justify-between text-gray-500"><span>Expenses</span><span>-${{ number_format($this->finance['expenses'], 2) }}</span></div>
                <div class="flex justify-between text-gray-500"><span>Discounts</span><span>-${{ number_format($this->finance['discount'], 2) }}</span></div>
                <div class="flex justify-between text-gray-500"><span>Shipping revenue</span><span>${{ number_format($this->finance['shipping'], 2) }}</span></div>
                <div class="flex justify-between text-gray-500"><span>Tax collected</span><span>${{ number_format($this->finance['tax'], 2) }}</span></div>
                <div class="flex justify-between border-t border-gray-100 dark:border-gray-800 pt-2">
                    <span class="font-semibold">Profit</span>
                    <span class="font-bold {{ $this->finance['profit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">${{ number_format($this->finance['profit'], 2) }} <span class="text-xs font-medium">({{ $this->finance['margin'] }}%)</span></span>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Expenses by category</h3>
            @forelse ($this->finance['byCategory'] as $e)
                <div class="mb-2">
                    <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400 mb-1"><span class="capitalize">{{ $e['category'] }}</span><span>-${{ number_format($e['amount'], 2) }} · {{ $e['count'] }}x</span></div>
                    <div class="h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden"><div class="h-full bg-red-400 rounded-full" style="width: {{ $this->finance['expenses'] > 0 ? round($e['amount'] / $this->finance['expenses'] * 100) : 0 }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No expenses recorded.</p>
            @endforelse
            <form wire:submit.prevent="addExpense" class="mt-3 space-y-2 border-t border-gray-100 dark:border-gray-800 pt-3">
                <div class="flex gap-2">
                    <input type="text" wire:model="expenseName" placeholder="Expense name *" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <input type="number" step="0.01" wire:model="expenseAmount" placeholder="Amount *" class="w-28 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div class="flex gap-2">
                    <input type="date" wire:model="expenseDate" value="{{ date('Y-m-d') }}" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <input type="text" wire:model="expenseCategory" placeholder="Category" class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <button type="submit" class="px-3 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Add</button>
                </div>
            </form>
            <div class="mt-2 space-y-1 text-xs text-gray-500">
                @foreach ($this->expenses as $ex)
                    <div class="flex justify-between"><span>{{ $ex['name'] }} · {{ \Carbon\Carbon::parse($ex['expense_date'])->format('M d') }}</span><span class="flex items-center gap-2">-${{ number_format($ex['amount'], 2) }}<button wire:click="deleteExpense({{ $ex['id'] }})" class="text-red-500 hover:underline">✕</button></span></div>
                @endforeach
            </div>
        </div>

        {{-- Forecast --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-5">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Forecast <span class="text-gray-400 font-normal">(linear trend, last 6 months)</span></h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Avg monthly revenue</span><span class="font-medium">${{ number_format($this->forecast['avg_monthly'], 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Next month (projected)</span><span class="font-bold text-gray-900 dark:text-gray-100">${{ number_format($this->forecast['next_revenue'], 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Expected orders</span><span class="font-medium">{{ number_format($this->forecast['next_orders']) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Expected growth</span><span class="font-medium {{ $this->forecast['growth'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $this->forecast['growth'] >= 0 ? '↑' : '↓' }} {{ abs($this->forecast['growth']) }}%</span></div>
                <div class="flex justify-between border-t border-gray-100 dark:border-gray-800 pt-2"><span class="text-gray-500">12-month projection</span><span class="font-bold">${{ number_format($this->forecast['yearly'], 0) }}</span></div>
            </div>
            <div class="text-[11px] text-gray-400 mt-3">Based on historical sales trend — updates as data grows.</div>
        </div>
    </div>

    {{-- Charts init --}}
    @script
    <script>
        window.buildReportCharts = function () {
            if (typeof ApexCharts === 'undefined') return;
            const monthly = @json($this->series);
            const trend = @json($this->trend);
            const statuses = @json($this->statusBreakdown);
            const target = @json($this->targetInfo);

            const mount = (el, opts) => {
                const node = document.querySelector('#' + el);
                if (!node) return;
                if (node._apex) node._apex.destroy();
                node._apex = new ApexCharts(node, opts);
                node._apex.render();
            };

            const theme = document.documentElement.classList.contains('dark');
            const grid = theme ? '#374151' : '#e5e7eb';
            const lbl = theme ? '#9ca3af' : '#6b7280';

            mount('trendChart', {
                chart: { type: 'area', height: 256, foreColor: lbl, toolbar: { show: false }, animations: { enabled: true } },
                stroke: { curve: 'smooth' },
                colors: ['#6366f1', '#10b981'],
                series: [
                    { name: 'Revenue', data: trend.map(t => t.revenue) },
                    { name: 'Orders', data: trend.map(t => t.orders) },
                ],
                xaxis: { categories: trend.map(t => t.label), labels: { rotate: -45 } },
                grid: { borderColor: grid },
                dataLabels: { enabled: false },
            });

            mount('monthlyChart', {
                chart: { type: 'bar', height: 256, foreColor: lbl, toolbar: { show: false }, stacked: false },
                colors: ['#6366f1', '#10b981'],
                series: [
                    { name: 'Revenue', type: 'bar', data: monthly.map(m => m.revenue) },
                    { name: 'Orders', type: 'line', data: monthly.map(m => m.orders) },
                ],
                xaxis: { categories: monthly.map(m => m.label), labels: { rotate: -45 } },
                grid: { borderColor: grid },
                dataLabels: { enabled: false },
                stroke: { width: [0, 2] },
            });

            mount('statusChart', {
                chart: { type: 'donut', height: 224, foreColor: lbl },
                labels: statuses.map(s => s.status.replace(/_/g, ' ')),
                series: statuses.map(s => Number(s.total)),
                dataLabels: { enabled: false },
                legend: { position: 'bottom', labels: { colors: lbl } },
            });

            mount('targetChart', {
                chart: { type: 'radialBar', height: 229, foreColor: lbl },
                series: [Math.min(100, target.pct || 0)],
                labels: ['Progress'],
                colors: ['#6366f1'],
                stroke: { lineCap: 'round' },
                plotOptions: {
                    radialBar: {
                        startAngle: -90,
                        endAngle: 90,
                        hollow: { size: '60%' },
                        track: { background: theme ? '#1f2937' : '#e4e7ec', strokeWidth: '100%' },
                        dataLabels: {
                            name: { show: false },
                            value: {
                                show: true,
                                fontSize: '30px',
                                fontWeight: 600,
                                color: theme ? '#f9fafb' : '#1d2939',
                                offsetY: 60,
                                formatter: v => Math.min(100, Number(v)).toFixed(1) + '%',
                            },
                        },
                    },
                },
            });
        };
        window.buildReportCharts();
        document.addEventListener('livewire:navigated', window.buildReportCharts);
        window.addEventListener('reports-updated', window.buildReportCharts);
    </script>
    @endscript
</div>
