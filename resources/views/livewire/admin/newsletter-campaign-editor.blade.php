<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $editing ? 'Edit Campaign' : 'New Campaign' }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Build your email broadcast here. Set the basics (name, subject, sender), compose the content
            from ready-made blocks, then choose who receives it. You can save as a draft, schedule it,
            or send it immediately.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: campaign details + blocks --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Campaign Details</h2>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Name</label>
                        <input type="text" wire:model="name" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="e.g. July Newsletter">
                        <p class="text-xs text-gray-500 mt-1">Internal name used to identify this campaign in lists and reports. Not shown to subscribers.</p>
                        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Subject</label>
                        <input type="text" wire:model="subject" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Email subject line">
                        <p class="text-xs text-gray-500 mt-1">The line recipients see in their inbox — keep it short and compelling.</p>
                        @error('subject') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Preview Text</label>
                        <input type="text" wire:model="previewText" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Shown next to subject in inbox">
                        <p class="text-xs text-gray-500 mt-1">The snippet of text shown next to the subject in the inbox to entice opens.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">From Name</label>
                            <input type="text" wire:model="fromName" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Store Name">
                            <p class="text-xs text-gray-500 mt-1">Name your subscribers see as the sender.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">From Email</label>
                            <input type="email" wire:model="fromEmail" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="no-reply@store.com">
                            <p class="text-xs text-gray-500 mt-1">Use your verified sending domain for reliable delivery.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Reply-To</label>
                            <input type="email" wire:model="replyEmail" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="hello@store.com">
                            <p class="text-xs text-gray-500 mt-1">Where subscriber replies land — use a monitored inbox.</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Schedule</label>
                        <input type="datetime-local" wire:model="scheduledAt" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Leave empty to send immediately / save as draft. For a future time, use “Save & Schedule”.</p>
                    </div>
                </div>
            </div>

            {{-- Block builder --}}
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Content Blocks</h2>
                    <div class="flex items-center gap-2">
                        <select wire:model="newBlockType" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-2 py-1.5 text-xs">
                            <option value="paragraph">Paragraph</option>
                            <option value="heading">Heading</option>
                            <option value="button">Button</option>
                            <option value="divider">Divider</option>
                            <option value="social">Social Links</option>
                            <option value="product">Product</option>
                            <option value="product_grid">Product Grid</option>
                            <option value="custom_html">Custom HTML</option>
                        </select>
                        <button wire:click="addBlock" class="px-2.5 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">+ Add</button>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mb-4">
                    Assemble your email from blocks — pick a type, click “+ Add”, then fill in its fields. Use ↑ ↓ to reorder and ✕ to remove.
                </p>

                <div class="space-y-4">
                    @forelse ($blocks as $i => $block)
                        <div wire:key="block-{{ $i }}" class="border border-gray-200 dark:border-gray-800 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $block['type'] }}</span>
                                <div class="flex items-center gap-1">
                                    @if ($i > 0)
                                        <button wire:click="moveBlockUp({{ $i }})" class="text-xs text-gray-500 hover:text-gray-700">↑</button>
                                    @endif
                                    @if ($i < count($blocks) - 1)
                                        <button wire:click="moveBlockDown({{ $i }})" class="text-xs text-gray-500 hover:text-gray-700">↓</button>
                                    @endif
                                    <button wire:click="removeBlock({{ $i }})" class="text-xs text-red-600 hover:text-red-800">✕</button>
                                </div>
                            </div>

                            @if ($block['type'] === 'paragraph')
                                <textarea wire:model="blocks.{{ $i }}.data.text" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Text content..."></textarea>
                                <p class="text-xs text-gray-500 mt-1">Body text. Plain line breaks are supported.</p>
                            @elseif ($block['type'] === 'heading')
                                <div class="space-y-2">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.text" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Heading text">
                                    <select wire:model="blocks.{{ $i }}.data.level" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-2 py-1.5 text-xs">
                                        <option value="h1">H1</option>
                                        <option value="h2">H2</option>
                                        <option value="h3">H3</option>
                                    </select>
                                    <p class="text-xs text-gray-500">Choose the heading size — H1 is the largest.</p>
                                </div>
                            @elseif ($block['type'] === 'button')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.label" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Button label">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.url" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="https://...">
                                    <input type="color" wire:model="blocks.{{ $i }}.data.color" class="h-9 rounded-lg border border-gray-300 dark:border-gray-700">
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Label is the button text, URL the destination, color its background.</p>
                            @elseif ($block['type'] === 'divider')
                                <p class="text-xs text-gray-500">Horizontal divider line — great for separating sections.</p>
                            @elseif ($block['type'] === 'social')
                                <div class="space-y-2">
                                    <input type="text" wire:model="blocks.{{ $i }}.data.links" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Social links (comma separated URLs)">
                                    <p class="text-xs text-gray-500">Paste profile URLs, separated by commas, to render social icons.</p>
                                </div>
                            @elseif ($block['type'] === 'product')
                                <div class="space-y-2">
                                    <select wire:model="blocks.{{ $i }}.data.product_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                                        <option value="">Select product...</option>
                                        @foreach ($products as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-xs text-gray-500">Choose a product to feature. Tick the parts to display below.</p>
                                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                        <input type="checkbox" wire:model="blocks.{{ $i }}.data.show_image" class="rounded"> Show image
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                        <input type="checkbox" wire:model="blocks.{{ $i }}.data.show_description" class="rounded"> Show description
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                        <input type="checkbox" wire:model="blocks.{{ $i }}.data.show_price" class="rounded"> Show price
                                    </label>
                                </div>
                            @elseif ($block['type'] === 'product_grid')
                                <div class="space-y-2">
                                    <select wire:model="blocks.{{ $i }}.data.order" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                                        <option value="latest">Latest</option>
                                        <option value="popular">Popular</option>
                                        <option value="discounted">Discounted</option>
                                    </select>
                                    <input type="number" wire:model="blocks.{{ $i }}.data.limit" min="1" max="12" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm w-24" placeholder="Limit">
                                    <p class="text-xs text-gray-500">Auto-fills products by ordering (latest/popular/discounted) up to the limit.</p>
                                </div>
                            @elseif ($block['type'] === 'custom_html')
                                <textarea wire:model="blocks.{{ $i }}.data.html" rows="4" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm font-mono text-xs" placeholder="<div>Custom HTML</div>"></textarea>
                                <p class="text-xs text-gray-500 mt-1">Advanced: raw HTML inserted verbatim into the email.</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 text-center py-4">No blocks yet. Add a block to start building.</p>
                    @endforelse
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button wire:click="save" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Draft</button>
                <button wire:click="saveAndSchedule" class="px-4 py-2 text-sm bg-amber-600 text-white rounded-lg hover:bg-amber-700">Save & Schedule</button>
                <button wire:click="saveAndSend" class="px-4 py-2 text-sm bg-green-600 text-white rounded-lg hover:bg-green-700">Save & Send</button>
            </div>
            <p class="text-xs text-gray-500">
                Save Draft stores the campaign without sending. Save & Schedule uses the date above. Save & Send queues delivery immediately.
            </p>
        </div>

        {{-- Right: audience --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Audience</h2>
                <div class="space-y-3">
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">Tags</label>
                    <div class="space-y-1.5 max-h-40 overflow-y-auto">
                        @foreach ($tags as $tag)
                            <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                <input type="checkbox" value="{{ $tag->id }}" wire:model="audience.tags" class="rounded"> {{ $tag->name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">Send only to subscribers carrying these tags.</p>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">Categories</label>
                    <div class="space-y-1.5 max-h-40 overflow-y-auto">
                        @foreach ($categories as $category)
                            <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                                <input type="checkbox" value="{{ $category->id }}" wire:model="audience.categories" class="rounded"> {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500">Limit to subscribers interested in these product categories.</p>
                    <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                        <input type="checkbox" wire:model="audience.all_subscribers" class="rounded"> All subscribers
                    </label>
                    <p class="text-xs text-gray-500">Ignores tag/category filters and targets your whole list.</p>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mt-2">Status</label>
                    <select wire:model="audience.status" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <option value="">Any status</option>
                        <option value="subscribed">Subscribed</option>
                        <option value="pending">Pending</option>
                    </select>
                    <p class="text-xs text-gray-500">“Subscribed” is recommended for campaign sends.</p>
                </div>
                <button wire:click="computeAudience" class="mt-4 px-3 py-1.5 text-xs bg-gray-800 dark:bg-gray-700 text-gray-100 rounded-lg hover:bg-gray-900">Estimate audience</button>
                @if (session()->has('audience_count'))
                    <p class="mt-2 text-xs text-green-600">≈ {{ number_format(session('audience_count')) }} recipients</p>
                @endif
                <p class="text-xs text-gray-500 mt-2">Estimate previews how many subscribers match the current filters before you send.</p>
            </div>
        </div>
    </div>
</div>