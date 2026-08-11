<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editing ? 'Edit Template' : 'New Template' }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Create reusable email layouts to keep your branding consistent across campaigns.
            Set the template name, subject, and category, then compose the content from blocks.
            Use the placeholders on the right to personalize each email when it's sent.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Template Details</h2>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Name</label>
                        <input type="text" wire:model="name" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="e.g. Welcome Email">
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Subject</label>
                        <input type="text" wire:model="subject" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Template subject line">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Category</label>
                            <select wire:model="category" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                                @foreach ($categories as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 pb-2">
                                <input type="checkbox" wire:model="isActive" class="rounded"> Active
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Content Blocks</h2>
                    <button wire:click="addBlock" class="px-2.5 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">+ Add Block</button>
                </div>
                <div class="space-y-4">
                    @forelse ($blocks as $i => $block)
                        <div wire:key="tblock-{{ $i }}" class="border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $block['type'] }}</span>
                                <button wire:click="removeBlock({{ $i }})" class="text-xs text-red-600 hover:text-red-800">✕</button>
                            </div>
                            @if ($block['type'] === 'paragraph')
                                <textarea wire:model="blocks.{{ $i }}.data.text" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Text content..."></textarea>
                            @elseif ($block['type'] === 'heading')
                                <input type="text" wire:model="blocks.{{ $i }}.data.text" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Heading text">
                            @elseif ($block['type'] === 'button')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.label" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Button label">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.url" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="https://...">
                                    <input type="color" wire:model="blocks.{{ $i }}.data.color" class="h-9 rounded-lg border border-gray-300 dark:border-gray-700">
                                </div>
                            @elseif ($block['type'] === 'divider')
                                <p class="text-xs text-gray-500">Horizontal divider line.</p>
                            @elseif ($block['type'] === 'social')
                                <input type="text" wire:model="blocks.{{ $i }}.data.links" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Social links (comma separated URLs)">
                            @elseif ($block['type'] === 'product')
                                <p class="text-xs text-gray-500">Dynamic product block (resolved at send time).</p>
                            @elseif ($block['type'] === 'product_grid')
                                <div class="grid grid-cols-2 gap-2">
                                    <select wire:model="blocks.{{ $i }}.data.order" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                                        <option value="latest">Latest</option>
                                        <option value="popular">Popular</option>
                                        <option value="discounted">Discounted</option>
                                    </select>
                                    <input type="number" wire:model="blocks.{{ $i }}.data.limit" min="1" max="12" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Limit">
                                </div>
                            @elseif ($block['type'] === 'custom_html')
                                <textarea wire:model="blocks.{{ $i }}.data.html" rows="4" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm font-mono text-xs" placeholder="<div>Custom HTML</div>"></textarea>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 text-center py-4">No blocks yet.</p>
                    @endforelse
                </div>
            </div>

            <button wire:click="save" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Template</button>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Available Placeholders</h2>
            <div class="space-y-2 text-xs">
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ first_name }}</code><span class="text-gray-500">Subscriber first name</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ last_name }}</code><span class="text-gray-500">Subscriber last name</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ email }}</code><span class="text-gray-500">Subscriber email</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ unsubscribe_url }}</code><span class="text-gray-500">Unsubscribe link</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ preferences_url }}</code><span class="text-gray-500">Preferences link</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ store_name }}</code><span class="text-gray-500">Store name</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ store_url }}</code><span class="text-gray-500">Store URL</span></p>
                <p class="flex items-center justify-between"><code class="text-indigo-600">@{{ current_year }}</code><span class="text-gray-500">Current year</span></p>
            </div>
        </div>
    </div>
</div>