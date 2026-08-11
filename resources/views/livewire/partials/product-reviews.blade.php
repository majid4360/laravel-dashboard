<div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-8">
    {{-- Summary --}}
    <div class="space-y-4">
        <div class="text-center p-6 border border-gray-200 dark:border-gray-800 rounded-xl">
            <p class="text-5xl font-bold text-gray-900 dark:text-gray-100">{{ $avgRating }}</p>
            <div class="flex justify-center gap-0.5 mt-2 text-amber-400">
                @for ($i = 1; $i <= 5; $i++)
                    <svg class="w-5 h-5 {{ $avgRating >= $i ? 'fill-amber-400' : 'fill-gray-300 dark:fill-gray-600' }}" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.977 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                @endfor
            </div>
            <p class="text-sm text-gray-500 mt-2">{{ $reviewsCount }} reviews</p>
        </div>

        <div class="space-y-2">
            @foreach ($ratingDistribution as $star => $pct)
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span class="w-6">{{ $star }}★</span>
                    <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
                    </div>
                    <span class="w-9 text-right">{{ $pct }}%</span>
                </div>
            @endforeach
        </div>

        <form wire:submit="submitReview" class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl space-y-3">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Write a Review</h3>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Your Rating</label>
                <div class="flex gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" wire:click="$set('reviewRating', {{ $i }})" class="text-2xl {{ $reviewRating >= $i ? 'text-amber-400' : 'text-gray-300 dark:text-gray-600' }}">★</button>
                    @endfor
                </div>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Name</label>
                <input type="text" wire:model="reviewName" placeholder="{{ auth()->user()?->name ?? 'Your name' }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Comment</label>
                <textarea wire:model="reviewComment" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
            </div>
            @error('reviewComment') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
            <button type="submit" class="w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">Submit Review</button>
        </form>
    </div>

    {{-- List --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Customer Reviews</h3>
            <select wire:model.live="reviewSort" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <option value="newest">Newest</option>
                <option value="rating_desc">Highest Rating</option>
                <option value="rating_asc">Lowest Rating</option>
            </select>
        </div>

        @forelse ($reviews as $review)
            <div class="py-4 border-b border-gray-200 dark:border-gray-800">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-sm font-semibold text-indigo-600 dark:text-indigo-300">
                        {{ strtoupper(substr($review->customer?->name ?? 'Guest', 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $review->customer?->name ?? 'Guest' }}</p>
                        <div class="flex items-center gap-2">
                            <span class="flex text-amber-400 text-xs">
                                @for ($i = 1; $i <= 5; $i++)
                                    <svg class="w-3.5 h-3.5 {{ $review->rating >= $i ? 'fill-amber-400' : 'fill-gray-300 dark:fill-gray-600' }}" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.977 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                    </svg>
                                @endfor
                            </span>
                            <span class="text-xs text-gray-400">{{ $review->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>
                @if ($review->comment)
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $review->comment }}</p>
                @endif
                @if ($review->reply)
                    <div class="mt-2 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Store Response</p>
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
