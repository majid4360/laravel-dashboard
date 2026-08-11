<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Status summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        @foreach ($counts as $status => $count)
            <button type="button" wire:click="$set('filterStatus', '{{ $status }}')"
                    class="p-4 rounded-xl border text-left transition-colors {{ $filterStatus === $status ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-indigo-300' }}">
                <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $count }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $statuses[$status] }}</p>
                @if ($status === 'pending' && $pendingCount > 0)
                    <span class="text-[10px] text-amber-600 dark:text-amber-400 font-semibold">{{ $pendingCount }} awaiting review</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($openReports > 0)
        <div class="mb-6 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-sm text-red-700 dark:text-red-300">
            <strong>{{ $openReports }}</strong> open report(s) on reviews. Flagged content needs attention.
        </div>
    @endif

    {{-- Filters + bulk --}}
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search reviews..." class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 w-56">
        <select wire:model.live="filterVerified" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            <option value="">All Purchases</option>
            <option value="1">Verified Purchase</option>
            <option value="0">Unverified</option>
        </select>
        @if (count(array_filter($selected ?? [])))
            <span class="text-xs text-gray-500 ml-2">{{ count(array_filter($selected)) }} selected</span>
            <div class="flex items-center gap-1">
                @foreach ($statuses as $key => $label)
                    <button wire:click="bulkStatus('{{ $key }}')" class="text-xs px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/30">{{ $label }}</button>
                @endforeach
                <button wire:click="bulkDelete" class="text-xs px-2 py-1 rounded bg-red-50 dark:bg-red-900/20 text-red-600 hover:bg-red-100">Delete</button>
            </div>
        @endif
    </div>

    {{-- List --}}
    @if ($viewing)
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="closeView"></div>
        <div class="fixed inset-y-0 right-0 z-[410] w-full max-w-2xl bg-white dark:bg-gray-900 shadow-2xl border-l border-gray-200 dark:border-gray-800 overflow-y-auto">
            <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between sticky top-0 bg-white dark:bg-gray-900">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100">Review Detail</h3>
                <button wire:click="closeView" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div class="p-5 space-y-4">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $viewing->title }}</p>
                    <p class="text-xs text-gray-500">{{ $viewing->product?->name }} · {{ $viewing->customer?->name ?? 'Guest' }} · {{ $viewing->created_at->format('M d, Y') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-yellow-500">{{ str_repeat('★', $viewing->rating) }}{{ str_repeat('☆', 5 - $viewing->rating) }}</span>
                    @if ($viewing->verified_purchase)
                        <span class="px-2 py-0.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded-full text-xs">✅ Verified Purchase</span>
                    @endif
                    @if ($viewing->featured)
                        <span class="px-2 py-0.5 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 rounded-full text-xs">★ Featured</span>
                    @endif
                    @if ($viewing->recommendation)
                        <span class="px-2 py-0.5 bg-gray-100 dark:bg-gray-800 rounded-full text-xs">
                            {{ $viewing->recommendation === 'recommend' ? '👍 Recommends' : ($viewing->recommendation === 'not_recommend' ? '👎 Not Recommended' : '🤔 Neutral') }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $viewing->comment }}</p>

                @if ($viewing->criteriaRatings->count())
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 mb-2">Criteria Ratings</h4>
                        <div class="space-y-1.5">
                            @foreach ($viewing->criteriaRatings as $cr)
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="w-40 text-gray-600 dark:text-gray-400">{{ $cr->criteria?->name }}</span>
                                    <div class="flex-1 h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $cr->rating / ($cr->criteria?->scale === 'percent' ? 100 : (int) $cr->criteria?->scale) * 100 }}%"></div>
                                    </div>
                                    <span class="w-12 text-right font-medium text-gray-700 dark:text-gray-300">{{ $cr->rating }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($viewing->pros->count() || $viewing->cons->count())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @if ($viewing->pros->count())
                            <div>
                                <h4 class="text-xs font-semibold text-green-600 mb-2">Pros</h4>
                                <ul class="space-y-1">
                                    @foreach ($viewing->pros as $pro)
                                        <li class="text-xs text-gray-600 dark:text-gray-400 flex gap-1.5"><span class="text-green-500">+</span>{{ $pro->text }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($viewing->cons->count())
                            <div>
                                <h4 class="text-xs font-semibold text-red-600 mb-2">Cons</h4>
                                <ul class="space-y-1">
                                    @foreach ($viewing->cons as $con)
                                        <li class="text-xs text-gray-600 dark:text-gray-400 flex gap-1.5"><span class="text-red-500">−</span>{{ $con->text }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($viewing->media->count())
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 mb-2">Media ({{ $viewing->media->count() }})</h4>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach ($viewing->media as $media)
                                <div class="relative group">
                                    @if ($media->media_type === 'video')
                                        <video src="{{ Storage::url($media->file_path) }}" class="w-full h-20 object-cover rounded-lg bg-gray-100 dark:bg-gray-800" muted></video>
                                    @else
                                        <img src="{{ Storage::url($media->file_path) }}" class="w-full h-20 object-cover rounded-lg bg-gray-100 dark:bg-gray-800">
                                    @endif
                                    <button wire:click="toggleApprovedMedia({{ $media->id }})"
                                            class="absolute bottom-1 left-1 text-[10px] px-1.5 py-0.5 rounded {{ $media->approved ? 'bg-green-500 text-white' : 'bg-gray-700 text-white' }}">
                                        {{ $media->approved ? 'Approved' : 'Approve' }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($viewing->order)
                    <div class="text-xs text-gray-500">
                        Order: <span class="font-medium">{{ $viewing->order->order_number }}</span> · {{ $viewing->order->created_at->format('M d, Y') }}
                    </div>
                @endif

                @if ($viewing->reports->count())
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 mb-2">Reports ({{ $viewing->reports->count() }})</h4>
                        @foreach ($viewing->reports as $report)
                            <div class="flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-800/50 rounded-lg mb-1 text-xs">
                                <span class="text-gray-700 dark:text-gray-300">{{ ucfirst($report->reason) }} <span class="text-gray-400">· {{ $report->status }}</span></span>
                                <span class="flex gap-1">
                                    <button wire:click="resolveReport({{ $report->id }}, 'resolved')" class="text-green-600 hover:underline">Resolve</button>
                                    <button wire:click="resolveReport({{ $report->id }}, 'dismissed')" class="text-gray-500 hover:underline">Dismiss</button>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="border-t border-gray-200 dark:border-gray-800 pt-4">
                    <h4 class="text-xs font-semibold text-gray-500 mb-2">Moderation Actions</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($statuses as $key => $label)
                            <button wire:click="setStatus({{ $viewing->id }}, '{{ $key }}')"
                                    class="px-3 py-1.5 text-xs rounded-lg border {{ $viewing->status === $key ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-indigo-300' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                        <button wire:click="toggleFeature({{ $viewing->id }})" class="px-3 py-1.5 text-xs rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-indigo-300">
                            {{ $viewing->featured ? 'Unfeature' : 'Feature' }}
                        </button>
                        <button wire:click="delete({{ $viewing->id }})" class="px-3 py-1.5 text-xs rounded-lg bg-red-50 dark:bg-red-900/20 text-red-600 border border-red-200 dark:border-red-800 hover:bg-red-100">Delete</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($reviews as $review)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex gap-3 min-w-0">
                        <input type="checkbox" wire:click="toggleSelect({{ $review->id }})" {{ ($selected[$review->id] ?? false) ? 'checked' : '' }} class="mt-1 rounded border-gray-300 text-indigo-600">
                        <div class="min-w-0">
                            <div class="flex items-center flex-wrap gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $review->title ?: 'Untitled Review' }}</p>
                                <span class="text-yellow-500 text-xs">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                @if ($review->verified_purchase)
                                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded-full text-[10px]">✅ Verified</span>
                                @endif
                                @if ($review->featured)
                                    <span class="px-1.5 py-0.5 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 rounded-full text-[10px]">★ Featured</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <a href="{{ route('shop.product', $review->product?->slug) }}" target="_blank" class="hover:text-indigo-600">{{ $review->product?->name }}</a>
                                · {{ $review->customer?->name ?? 'Guest' }} · {{ $review->created_at->format('M d, Y') }}
                            </p>
                            @if ($review->openReports->count())
                                <p class="text-xs text-red-600 mt-1"><strong>{{ $review->openReports->count() }}</strong> open report(s): {{ $review->openReports->pluck('reason')->unique()->implode(', ') }}</p>
                            @endif
                            <p class="text-sm text-gray-700 dark:text-gray-300 mt-2 line-clamp-2">{{ $review->comment }}</p>
                            <div class="flex flex-wrap gap-3 mt-2 text-xs text-gray-500">
                                <span>👍 {{ $review->helpful_count }}</span>
                                <span>👎 {{ $review->not_helpful_count }}</span>
                                @if ($review->media->count()) <span>📷 {{ $review->media->count() }}</span> @endif
                                @if ($review->criteriaRatings->count()) <span>Criteria: {{ $review->criteriaRatings->count() }}</span> @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <span class="text-xs font-medium px-2 py-1 rounded {{ $review->status === 'approved' ? 'bg-green-100 dark:bg-green-900/30 text-green-700' : ($review->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($review->status === 'spam' ? 'bg-purple-100 text-purple-800' : ($review->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600'))) }}">
                            {{ $statuses[$review->status] ?? ucfirst($review->status) }}
                        </span>
                        <button wire:click="view({{ $review->id }})" class="text-xs text-indigo-600 hover:text-indigo-800">View</button>
                        <button wire:click="delete({{ $review->id }})" class="text-xs text-red-600 hover:text-red-800">Delete</button>
                    </div>
                </div>

                @if ($editingId === $review->id)
                    <div class="mt-3 flex gap-2">
                        <input type="text" wire:model="reply" placeholder="Reply to review..." class="flex-1 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <button wire:click="saveReply" class="px-3 py-2 bg-indigo-600 text-white text-sm rounded-lg">Save</button>
                        <button wire:click="cancelReply" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
                    </div>
                @elseif ($review->status === 'approved' || $review->reply)
                    <button wire:click="editReply({{ $review->id }})" class="mt-2 text-xs text-indigo-600 hover:text-indigo-800">{{ $review->reply ? 'Edit reply' : 'Reply' }}</button>
                @endif
                @if ($review->reply)
                    <p class="text-xs text-gray-500 mt-1 bg-gray-50 dark:bg-gray-800/50 rounded p-2"><span class="font-semibold">Store reply:</span> {{ $review->reply }}</p>
                @endif
            </div>
        @empty
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-12 text-center text-sm text-gray-500">No reviews found.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $reviews->links(data: ['scrollTo' => false]) }}</div>
</div>
