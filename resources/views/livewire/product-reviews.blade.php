<div>
    @if (session()->has('productReviewMessage'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('productReviewMessage') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[320px_1fr] gap-8">
        {{-- Summary column --}}
        <div class="space-y-4">
            <div class="text-center p-6 border border-gray-200 dark:border-gray-800 rounded-xl bg-white dark:bg-gray-900">
                <p class="text-5xl font-bold text-gray-900 dark:text-gray-100">{{ $avgRating }}</p>
                <div class="flex justify-center gap-0.5 mt-2 text-amber-400">
                    @for ($i = 1; $i <= 5; $i++)
                        <svg class="w-5 h-5 {{ $avgRating >= $i ? 'fill-amber-400' : 'fill-gray-300 dark:fill-gray-600' }}" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.977 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    @endfor
                </div>
                <p class="text-sm text-gray-500 mt-2">{{ $reviewsCount }} reviews</p>
                @if ($reviewsCount)
                    <div class="mt-3 flex items-center justify-center gap-2">
                        <span class="text-2xl">{{ $recommendPercent >= 60 ? '👍' : ($recommendPercent >= 40 ? '🤔' : '👎') }}</span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $recommendPercent }}%</p>
                            <p class="text-xs text-gray-500">would recommend this</p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Criteria breakdown --}}
            @if ($criteriaBreakdown->filter(fn ($c) => $c['avg'] !== null)->count())
                <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl bg-white dark:bg-gray-900">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-3">Ratings Breakdown</h3>
                    <div class="space-y-2">
                        @foreach ($criteriaBreakdown as $c)
                            @if ($c['avg'] === null) @continue @endif
                            <div class="flex items-center gap-2 text-xs">
                                <span class="w-32 text-gray-600 dark:text-gray-400 truncate">{{ $c['name'] }}</span>
                                <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $c['avg'] / ($c['scale'] === 'percent' ? 100 : (int) $c['scale']) * 100 }}%"></div>
                                </div>
                                <span class="w-10 text-right font-medium text-gray-700 dark:text-gray-300">
                                    {{ $c['avg'] }}{{ $c['scale'] === 'percent' ? '%' : '/' . $c['scale'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Star distribution --}}
            <div class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl bg-white dark:bg-gray-900 space-y-2">
                @foreach ($ratingDistribution as $star => $pct)
                    <button wire:click="$set('filterRating', {{ $star }})" class="w-full flex items-center gap-2 text-xs {{ $filterRating == $star ? 'text-indigo-600 font-semibold' : 'text-gray-500' }}">
                        <span class="w-6">{{ $star }}★</span>
                        <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-9 text-right">{{ $pct }}%</span>
                    </button>
                @endforeach
                @if ($filterRating)
                    <button wire:click="$set('filterRating', '')" class="text-xs text-indigo-600 hover:underline">Clear rating filter</button>
                @endif
            </div>
        </div>

        {{-- List column --}}
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Customer Reviews</h3>
                <div class="flex items-center gap-2">
                    <select wire:model.live="sort" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <option value="newest">Newest</option>
                        <option value="oldest">Oldest</option>
                        <option value="rating_desc">Highest Rating</option>
                        <option value="rating_asc">Lowest Rating</option>
                        <option value="helpful">Most Helpful</option>
                    </select>
                    <button wire:click="$set('showForm', true)" class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded-lg hover:bg-indigo-700">Write a Review</button>
                </div>
            </div>

            {{-- Review form --}}
            @if ($showForm)
                <form wire:submit="submit" class="p-5 border border-indigo-300 dark:border-indigo-700 rounded-xl bg-indigo-50/50 dark:bg-indigo-900/10 mb-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Write a Review</h4>
                        <button type="button" wire:click="$set('showForm', false)" class="text-gray-400 hover:text-gray-600">&times;</button>
                    </div>

                    {{-- Overall rating --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Overall Rating *</label>
                        <div class="flex gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" wire:click="$set('overallRating', {{ $i }})" class="text-3xl {{ $overallRating >= $i ? 'text-amber-400' : 'text-gray-300 dark:text-gray-600' }}">★</button>
                            @endfor
                        </div>
                        @error('overallRating') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Criteria sliders --}}
                    @if (count($criteria))
                        <div class="space-y-3">
                            <h5 class="text-xs font-semibold text-gray-600 dark:text-gray-400">Rate by Criteria</h5>
                            @foreach ($criteria as $c)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <label class="text-gray-700 dark:text-gray-300">
                                            {{ $c['name'] }}
                                            @if ($c['is_required']) <span class="text-red-500">*</span> @endif
                                        </label>
                                        @if ($c['scale'] === 'percent')
                                            <span class="font-medium text-indigo-600">{{ $criteriaRatings[$c['id']] ?? 0 }}%</span>
                                        @else
                                            <span class="font-medium text-indigo-600">{{ $criteriaRatings[$c['id']] ?? 0 }} / {{ $c['scale'] }}</span>
                                        @endif
                                    </div>
                                    @if ($c['type'] === 'stars')
                                        <div class="flex gap-1">
                                            @for ($i = 1; $i <= (int) $c['scale']; $i++)
                                                <button type="button" wire:click="$set('criteriaRatings.{{ $c['id'] }}', {{ $i }})"
                                                        class="text-xl {{ ($criteriaRatings[$c['id']] ?? 0) >= $i ? 'text-amber-400' : 'text-gray-300 dark:text-gray-600' }}">★</button>
                                            @endfor
                                        </div>
                                    @else
                                        <input type="range" wire:model.live="criteriaRatings.{{ $c['id'] }}"
                                               min="1" max="{{ $c['scale'] === 'percent' ? 100 : (int) $c['scale'] }}" step="{{ $c['scale'] === '5' ? 1 : 0.5 }}"
                                               class="w-full accent-indigo-600">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Title --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Review Title *</label>
                        <input type="text" wire:model="title" placeholder="Summarize your experience"
                               class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('title') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Content with counter --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Your Review *</label>
                        <textarea wire:model="content" rows="4" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                        <div class="flex items-center justify-between mt-1">
                            <div>
                                @error('content') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                            </div>
                            <span class="text-xs text-gray-400">{{ strlen($content) }}/3000</span>
                        </div>
                    </div>

                    {{-- Recommendation --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Do you recommend this product?</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($recommendations as $key => $label)
                                <button type="button" wire:click="$set('recommendation', '{{ $key }}')"
                                        class="px-3 py-1.5 text-xs rounded-lg border {{ $recommendation === $key ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pros --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Pros <span class="text-gray-400">(optional)</span></label>
                        <div class="space-y-1.5">
                            @foreach ($pros as $index => $pro)
                                <div class="flex items-center gap-2">
                                    <input type="text" wire:model="pros.{{ $index }}" placeholder="e.g. Excellent battery life"
                                           class="flex-1 px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    <button type="button" wire:click="movePro({{ $index }}, -1)" class="text-gray-400 hover:text-gray-600 text-xs">&uarr;</button>
                                    <button type="button" wire:click="movePro({{ $index }}, 1)" class="text-gray-400 hover:text-gray-600 text-xs">&darr;</button>
                                    <button type="button" wire:click="removePro({{ $index }})" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="addPro" class="mt-1.5 text-xs text-indigo-600 hover:underline">+ Add Pro</button>
                    </div>

                    {{-- Cons --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Cons <span class="text-gray-400">(optional)</span></label>
                        <div class="space-y-1.5">
                            @foreach ($cons as $index => $con)
                                <div class="flex items-center gap-2">
                                    <input type="text" wire:model="cons.{{ $index }}" placeholder="e.g. Expensive"
                                           class="flex-1 px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    <button type="button" wire:click="moveCon({{ $index }}, -1)" class="text-gray-400 hover:text-gray-600 text-xs">&uarr;</button>
                                    <button type="button" wire:click="moveCon({{ $index }}, 1)" class="text-gray-400 hover:text-gray-600 text-xs">&darr;</button>
                                    <button type="button" wire:click="removeCon({{ $index }})" class="text-red-500 hover:text-red-700 text-xs">&times;</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="addCon" class="mt-1.5 text-xs text-indigo-600 hover:underline">+ Add Con</button>
                    </div>

                    {{-- Media --}}
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Photos & Videos <span class="text-gray-400">(optional)</span></label>
                        <input type="file" wire:model="media" multiple accept="image/*,video/*"
                               class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:bg-indigo-50 dark:file:bg-indigo-900/20 file:text-indigo-600 file:font-medium hover:file:bg-indigo-100">
                        <div class="flex flex-wrap gap-2 mt-2">
                            @foreach ($media as $index => $upload)
                                @if ($upload)
                                    <div class="relative group">
                                        @if (str_starts_with($upload->getMimeType(), 'video/'))
                                            <video src="{{ $upload->temporaryUrl() }}" class="w-20 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700" muted></video>
                                        @else
                                            <img src="{{ $upload->temporaryUrl() }}" class="w-20 h-20 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                        @endif
                                        <button type="button" wire:click="removeMedia({{ $index }})" class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-red-500 text-white rounded-full text-xs hover:bg-red-600">&times;</button>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @error('media.*') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500">
                            @if (auth()->check())
                                You are reviewing as <strong>{{ auth()->user()->name }}</strong>. Your review will appear after moderation.
                            @else
                                <a href="{{ route('login') }}" class="text-indigo-600 hover:underline">Sign in</a> to verify your purchase. Reviews are public.
                            @endif
                        </p>
                        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Submit Review</button>
                    </div>
                </form>
            @endif

            {{-- Review list --}}
            @forelse ($reviews as $review)
                <div class="py-4 border-b border-gray-200 dark:border-gray-800" id="review-{{ $review->id }}">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-sm font-semibold text-indigo-600 dark:text-indigo-300">
                            {{ strtoupper(substr($review->customer?->name ?? 'Guest', 0, 1)) }}
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $review->customer?->name ?? 'Guest' }}</p>
                                @if ($review->verified_purchase)
                                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded-full text-[10px] font-medium">✅ Verified Purchase</span>
                                @endif
                                @if ($review->featured)
                                    <span class="px-1.5 py-0.5 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 rounded-full text-[10px] font-medium">★ Featured</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="flex text-amber-400 text-xs">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="w-3.5 h-3.5 {{ $review->rating >= $i ? 'fill-amber-400' : 'fill-gray-300 dark:fill-gray-600' }}" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.977 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                        </svg>
                                    @endfor
                                </span>
                                <span class="text-xs text-gray-400">{{ $review->created_at->format('M d, Y') }}</span>
                                @if ($review->recommendation)
                                    <span class="text-xs">{{ $review->recommendation === 'recommend' ? '👍 Recommends' : ($review->recommendation === 'not_recommend' ? '👎 Not Recommended' : '🤔 Neutral') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($review->title)
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $review->title }}</p>
                    @endif
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-line">{{ $review->comment }}</p>

                    {{-- Criteria ratings inline --}}
                    @if ($review->criteriaRatings->count())
                        <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2">
                            @foreach ($review->criteriaRatings as $cr)
                                <span class="text-xs text-gray-500">
                                    {{ $cr->criteria?->name }}:
                                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $cr->rating }}{{ $cr->criteria?->scale === 'percent' ? '%' : '/' . $cr->criteria?->scale }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif

                    {{-- Pros / Cons --}}
                    @if ($review->pros->count() || $review->cons->count())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                            @if ($review->pros->count())
                                <div class="p-3 bg-green-50/60 dark:bg-green-900/10 rounded-lg">
                                    <p class="text-xs font-semibold text-green-700 dark:text-green-400 mb-1">Pros</p>
                                    <ul class="space-y-0.5">
                                        @foreach ($review->pros as $pro)
                                            <li class="text-xs text-gray-600 dark:text-gray-400 flex gap-1"><span class="text-green-600">+</span>{{ $pro->text }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if ($review->cons->count())
                                <div class="p-3 bg-red-50/60 dark:bg-red-900/10 rounded-lg">
                                    <p class="text-xs font-semibold text-red-700 dark:text-red-400 mb-1">Cons</p>
                                    <ul class="space-y-0.5">
                                        @foreach ($review->cons as $con)
                                            <li class="text-xs text-gray-600 dark:text-gray-400 flex gap-1"><span class="text-red-600">−</span>{{ $con->text }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Media --}}
                    @if ($review->approvedMedia->count())
                        <div class="flex flex-wrap gap-2 mt-3">
                            @foreach ($review->approvedMedia as $media)
                                @if ($media->media_type === 'video')
                                    <video src="{{ Storage::url($media->file_path) }}" controls class="w-32 h-24 object-cover rounded-lg bg-gray-100 dark:bg-gray-800"></video>
                                @else
                                    <a href="{{ Storage::url($media->file_path) }}" target="_blank">
                                        <img src="{{ Storage::url($media->file_path) }}" class="w-20 h-20 object-cover rounded-lg bg-gray-100 dark:bg-gray-800 hover:opacity-80" loading="lazy">
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- Purchase info --}}
                    @if ($review->order)
                        <p class="text-xs text-gray-400 mt-2">Purchased {{ $review->order->created_at->format('M Y') }} · Order {{ $review->order->order_number }}</p>
                    @endif

                    {{-- Helpful + Report --}}
                    <div class="flex items-center gap-4 mt-3">
                        <div class="flex items-center gap-1 text-xs">
                            <span class="text-gray-500">Was this helpful?</span>
                            @if ($votedReviewIds->contains($review->id))
                                <span class="text-gray-400">Thanks for your feedback!</span>
                            @else
                                <button wire:click="vote({{ $review->id }}, true)" class="px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-green-400 hover:text-green-600">👍 {{ $review->helpful_count }}</button>
                                <button wire:click="vote({{ $review->id }}, false)" class="px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-red-400 hover:text-red-600">👎 {{ $review->not_helpful_count }}</button>
                            @endif
                        </div>
                        @if ($review->helpful_count > 0 && $review->helpful_count > $review->not_helpful_count)
                            <span class="text-xs text-gray-400">{{ $review->helpful_count }} people found this review helpful</span>
                        @endif
                        <button wire:click="openReport({{ $review->id }})" class="ml-auto text-xs text-gray-400 hover:text-red-600">Report</button>
                    </div>

                    {{-- Reply --}}
                    @if ($review->reply)
                        <div class="mt-3 p-3 bg-indigo-50/60 dark:bg-indigo-900/20 rounded-lg">
                            <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 mb-1">Store Response</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $review->reply }}</p>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500 text-center py-10">No reviews yet. Be the first to review this product!</p>
            @endforelse

            <div class="mt-4">{{ $reviews->links(data: ['scrollTo' => false]) }}</div>
        </div>
    </div>

    {{-- Report modal --}}
    @if ($showReport)
        <div class="fixed inset-0 z-[400] bg-black/60" wire:click="closeReport"></div>
        <div class="fixed inset-0 z-[410] flex items-center justify-center p-4 pointer-events-none">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-md p-6 pointer-events-auto">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Report Review</h3>
                    <button wire:click="closeReport" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Reason *</label>
                        <select wire:model="reportReason" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Select a reason...</option>
                            @foreach ($reportReasons as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reportReason') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Notes <span class="text-gray-400">(optional)</span></label>
                        <textarea wire:model="reportNotes" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                    <button wire:click="submitReport" class="w-full px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700">Submit Report</button>
                </div>
            </div>
        </div>
    @endif
</div>
