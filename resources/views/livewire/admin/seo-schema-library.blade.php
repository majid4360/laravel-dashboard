<div>
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search schema types..." class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 w-64">
        <select wire:model.live="category" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Categories</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}">{{ $cat }}</option>
            @endforeach
        </select>
        <span class="text-xs text-gray-500 ml-auto">{{ $schemas->count() }} schema types</span>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th class="px-4 py-3">Schema Type</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3 text-right">Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($schemas as $type => $schema)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3">
                                <button wire:click="view('{{ $type }}')" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline text-left">{{ $type }}</button>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">{{ $schema['category'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $schema['description'] }}</td>
                            <td class="px-4 py-3 text-right">
                                <button wire:click="view('{{ $type }}')" class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-indigo-400 hover:text-indigo-600">
                                    {{ $viewingType === $type ? 'Hide' : 'View Code' }}
                                </button>
                            </td>
                        </tr>
                        @if ($viewingType === $type)
                            <tr>
                                <td colspan="4" class="px-4 py-4 bg-gray-50 dark:bg-gray-800/50">
                                    <div class="flex items-center justify-between mb-2">
                                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">JSON-LD Code</p>
                                        <button type="button" onclick="navigator.clipboard.writeText(this.closest('div').querySelector('code').innerText); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy',1500)"
                                                class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-indigo-400">Copy</button>
                                    </div>
                                    <code class="block text-xs text-gray-700 dark:text-gray-300 font-mono whitespace-pre-wrap bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-4">{{ json_encode($schema['example'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="4" class="px-4 py-12 text-center text-sm text-gray-500">No schema types match your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
