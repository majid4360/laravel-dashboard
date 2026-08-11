<div>
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4 mb-4">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div><input type="text" wire:model.debounce.300ms="search" placeholder="Search phone or message..." class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            <div>
                <select wire:model="status" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select wire:model="providerId" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All providers</option>
                    @foreach ($providers as $provider)
                        <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select wire:model="templateId" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="">All templates</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                    <th class="px-4 py-3">To</th>
                    <th class="px-4 py-3">Message</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3">Template</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Sent At</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-gray-700 dark:text-gray-300">{{ $log->to }}</td>
                        <td class="px-4 py-3 max-w-[240px]">
                            <p class="text-gray-600 dark:text-gray-400 truncate" title="{{ $log->message }}">{{ $log->message }}</p>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $log->provider?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $log->template?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ in_array($log->status, ['sent', 'delivered', 'seen']) ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($log->status === 'failed' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-gray-100 text-gray-600') }}">{{ $log->status }}</span>
                            @if ($log->error)
                                <p class="text-xs text-red-500 mt-1" title="{{ $log->error }}">{{ \Illuminate\Support\Str::limit($log->error, 40) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $log->sent_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3">
                            <div x-data="{ open: false }" class="relative">
                                <button @click="open = !open" class="text-gray-400 hover:text-gray-600">⋯</button>
                                <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 z-10 mt-1 w-40 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg p-1">
                                    <button wire:click="resend({{ $log->id }})" class="block w-full text-left px-3 py-1.5 text-xs text-indigo-600 hover:bg-gray-100 dark:hover:bg-gray-700 rounded">Resend</button>
                                    <button wire:click="delete({{ $log->id }})" class="block w-full text-left px-3 py-1.5 text-xs text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700 rounded">Delete</button>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">No SMS logs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links(data: ['scrollTo' => false]) }}</div>
</div>