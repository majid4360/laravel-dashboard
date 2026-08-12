<div>
    @if (session()->has('seoPanelMessage'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('seoPanelMessage') }}</div>
    @endif

    <div class="space-y-6">
        {{-- Score --}}
        <div class="flex items-center gap-6 p-5 border border-gray-200 dark:border-gray-800 rounded-xl">
            <div class="flex-shrink-0 text-center">
                <div class="relative w-20 h-20">
                    <svg class="w-20 h-20 -rotate-90" viewBox="0 0 36 36">
                        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#e5e7eb" stroke-width="3" />
                        <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="{{ match(true) { $score >= 90 => '#22c55e', $score >= 70 => '#eab308', $score >= 50 => '#f97316', default => '#ef4444' } }}" stroke-width="3" stroke-dasharray="{{ $score }}, 100" />
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center text-lg font-bold text-gray-900 dark:text-gray-100">{{ $score }}</span>
                </div>
            </div>
            <div>
                <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    {{ $analysis['grade']['label'] ?? '—' }}
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    SEO score / 100. Improve your title, description, and focus keywords to raise it.
                </p>
                <div class="flex flex-wrap gap-2 mt-2">
                    @foreach (($analysis['checks'] ?? []) as $name => $check)
                        <span class="text-[10px] px-2 py-0.5 rounded-full {{ $check['pass'] ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' }}">
                            {{ ucwords(str_replace('_', ' ', $name)) }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Focus keywords --}}
        <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-3">Focus Keywords</h3>
            <div class="flex flex-wrap gap-2 mb-3">
                @foreach ($focusKeywords as $index => $keyword)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-900/20 text-xs text-indigo-700 dark:text-indigo-300">
                        {{ $keyword }}
                        <button type="button" wire:click="removeKeyword({{ $index }})" class="text-indigo-400 hover:text-red-500">&times;</button>
                    </span>
                @endforeach
            </div>
            <div class="flex gap-2">
                <input type="text" wire:model="newKeyword" wire:keydown.enter="addKeyword" placeholder="Add a focus keyword..." class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <button type="button" wire:click="addKeyword" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Add</button>
            </div>
            @if (count($keywords))
                <div class="mt-3 space-y-1.5">
                    @foreach ($keywords as $kw)
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-40 truncate text-gray-600 dark:text-gray-400">{{ $kw['keyword'] }}</span>
                            <span class="text-gray-500">{{ $kw['count'] }}x · {{ $kw['density'] }}% density</span>
                            <span class="px-1.5 py-0.5 rounded-full {{ $kw['status'] === 'ok' ? 'bg-green-100 dark:bg-green-900/30 text-green-700' : ($kw['status'] === 'warning' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-700') }}">{{ $kw['status'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Title --}}
            <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-3">SEO Title</h3>
                <input type="text" wire:model.live="title" placeholder="e.g. Best Gaming Laptop 2026" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <div class="flex items-center justify-between mt-1.5 text-xs text-gray-500">
                    <span>{{ $analysis['title']['length'] ?? 0 }} / 60 characters · ~{{ $analysis['title']['pixel_width'] ?? 0 }}px</span>
                    <span class="{{ $analysis['title']['status'] === 'ok' ? 'text-green-600' : ($analysis['title']['status'] === 'warning' ? 'text-yellow-600' : 'text-red-600') }}">{{ ucfirst($analysis['title']['status'] ?? '') }}</span>
                </div>
                @foreach (($analysis['title']['messages'] ?? []) as $msg)
                    <p class="text-xs text-gray-500 mt-1">• {{ $msg }}</p>
                @endforeach
            </div>

            {{-- Meta description --}}
            <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-3">Meta Description</h3>
                <textarea wire:model.live="description" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                <div class="flex items-center justify-between mt-1.5 text-xs text-gray-500">
                    <span>{{ $analysis['description']['length'] ?? 0 }} / 160 characters</span>
                    <span class="{{ $analysis['description']['status'] === 'ok' ? 'text-green-600' : ($analysis['description']['status'] === 'warning' ? 'text-yellow-600' : 'text-red-600') }}">{{ ucfirst($analysis['description']['status'] ?? '') }}</span>
                </div>
                @foreach (($analysis['description']['messages'] ?? []) as $msg)
                    <p class="text-xs text-gray-500 mt-1">• {{ $msg }}</p>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Social --}}
            <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl space-y-3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Social Sharing</h3>
                <div><label class="block text-xs text-gray-500 mb-1">Open Graph Title</label><input type="text" wire:model.live="ogTitle" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Open Graph Description</label><textarea wire:model.live="ogDescription" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-xs text-gray-500 mb-1">Open Graph Image (URL)</label><input type="text" wire:model.live="ogImage" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs text-gray-500 mb-1">X (Twitter) Title</label><input type="text" wire:model.live="twitterTitle" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Twitter Card</label>
                        <select wire:model.live="twitterCard" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="summary">Summary</option>
                            <option value="summary_large_image">Large Image</option>
                        </select>
                    </div>
                </div>
                <div><label class="block text-xs text-gray-500 mb-1">X (Twitter) Description</label><textarea wire:model.live="twitterDescription" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea></div>
                <div><label class="block text-xs text-gray-500 mb-1">X (Twitter) Image</label><input type="text" wire:model.live="twitterImage" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
            </div>

            {{-- Advanced --}}
            <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl space-y-3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Advanced</h3>
                <div><label class="block text-xs text-gray-500 mb-1">Canonical URL (optional override)</label><input type="text" wire:model.live="canonicalUrl" placeholder="https://yourstore.com/product/slug" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div><label class="block text-xs text-gray-500 mb-1">Breadcrumb Title</label><input type="text" wire:model="breadcrumbTitle" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1.5">Robots</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['index' => 'Index', 'follow' => 'Follow', 'archive' => 'Archive', 'snippet' => 'Snippet', 'imageindex' => 'Image Index', 'translate' => 'Translate'] as $key => $label)
                            <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                                <input type="checkbox" wire:click="toggleRobot('{{ $key }}')" {{ ($robots[$key] ?? false) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs text-gray-500">Schema Types</label>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('seo.schemas') }}" target="_blank" class="text-[10px] text-indigo-600 hover:underline inline-flex items-center gap-1">
                                Schema Types Table
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            <button type="button" wire:click="toggleSchemaCode" class="text-[10px] px-2 py-1 rounded border {{ $showSchemaCode ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-indigo-400' }}">
                                {{ $showSchemaCode ? 'Hide Code' : 'View Schema Code' }}
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mb-2">Select the structured-data types to include on this page. Each selected type generates a JSON-LD block injected into the page <code>&lt;head&gt;</code> so search engines can understand the content.</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($schemaTypeOptions as $type)
                            <button type="button" wire:click="toggleSchema('{{ $type }}')"
                                    class="text-[10px] px-2 py-1 rounded-full border {{ in_array($type, $schemaTypes) ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400' }}">
                                {{ $type }}
                            </button>
                        @endforeach
                    </div>

                    @if ($showSchemaCode)
                        <div class="mt-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">Generated JSON-LD ({{ count($builtSchemas) }} block{{ count($builtSchemas) !== 1 ? 's' : '' }})</p>
                                @if (count($builtSchemas))
                                    <button type="button" onclick="navigator.clipboard.writeText(this.closest('div').querySelector('code').innerText); this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy All',1500)" class="text-[10px] px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300">Copy All</button>
                                @endif
                            </div>
                            @if (count($builtSchemas))
                                <code class="block text-[10px] text-gray-700 dark:text-gray-300 font-mono whitespace-pre-wrap overflow-x-auto">{{ json_encode($builtSchemas, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code>
                            @else
                                <p class="text-xs text-gray-500">Select at least one schema type to see the generated code.</p>
                            @endif
                        </div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Manual Schema Override (JSON-LD)</label>
                    <textarea wire:model="schemaJson" rows="4" placeholder='{"@type": "Product", "name": "..."}' class="w-full px-3 py-2 text-sm font-mono border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" wire:click="save" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save SEO Settings</button>
            <button type="button" wire:click="refreshAnalysis" class="px-5 py-2.5 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg">Refresh Analysis</button>
        </div>
    </div>
</div>
