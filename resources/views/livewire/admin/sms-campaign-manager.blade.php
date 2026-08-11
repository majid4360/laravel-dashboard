<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="mb-4 p-3 bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 text-sm rounded-lg">{{ session('error') }}</div>
    @endif

    @if ($creating)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editingId ? 'Edit Campaign' : 'New Campaign' }}</h2>
                <button wire:click="cancel" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Back</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Campaign Name *</label><input type="text" wire:model="editing.name" placeholder="e.g. Summer Sale Blast" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                    <select wire:model="editing.type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="bulk">Bulk</option>
                        <option value="transactional">Transactional</option>
                        <option value="marketing">Marketing</option>
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Provider</label>
                    <select wire:model="editing.provider_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="">Default provider</option>
                        @foreach ($providers as $provider)
                            <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Template</label>
                    <select wire:model="editing.template_id" wire:change="updatedEditingTemplateId" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="">— Plain Message —</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scheduled At</label><input type="datetime-local" wire:model="editing.scheduled_at" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message *</label><textarea wire:model="editing.message" rows="4" placeholder="Type your message..." class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Recipients * (one per line, comma or semicolon separated)</label><textarea wire:model="recipientsRaw" rows="6" placeholder="09xxxxxxxxx&#10;09xxxxxxxxx&#10;09xxxxxxxxx" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
            </div>

            <div class="mt-6">
                <button wire:click="launch" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Launch Campaign</button>
            </div>
        </div>
    @else
        <div class="flex justify-end mb-4">
            <button wire:click="create" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">+ New Campaign</button>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-gray-500 border-b border-gray-200 dark:border-gray-800">
                        <th class="px-4 py-3">Campaign</th>
                        <th class="px-4 py-3">Provider</th>
                        <th class="px-4 py-3">Recipients</th>
                        <th class="px-4 py-3">Sent / Failed</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Scheduled</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($campaigns as $campaign)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $campaign->name }}</p>
                                <p class="text-xs text-gray-500 truncate max-w-[200px]">{{ $campaign->message }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $campaign->provider?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $campaign->recipients_count }}</td>
                            <td class="px-4 py-3"><span class="text-green-600">{{ $campaign->successful_count }}</span> / <span class="text-red-600">{{ $campaign->failed_count }}</span></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $campaign->status === 'completed' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : ($campaign->status === 'failed' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300') }}">{{ $campaign->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $campaign->scheduled_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 flex gap-3 text-xs">
                                <button wire:click="edit({{ $campaign->id }})" class="text-indigo-600 hover:text-indigo-800">Edit</button>
                                <button wire:click="delete({{ $campaign->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">No campaigns yet. Launch your first SMS campaign.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $campaigns->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>