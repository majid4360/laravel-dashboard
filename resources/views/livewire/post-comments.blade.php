<div>
    @if ($successMessage)
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ $successMessage }}</div>
    @endif

    {{-- List --}}
    @if ($total)
        <div class="mb-8">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-4">{{ $total }} comment{{ $total !== 1 ? 's' : '' }}</h4>
            <div class="space-y-5">
                @foreach ($comments as $c)
                    <div class="flex gap-3">
                        <div class="w-9 h-9 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-sm font-semibold text-indigo-600 dark:text-indigo-300 flex-shrink-0">
                            {{ strtoupper(substr($c->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $c->name }}</span>
                                @if ($c->user_id)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 font-medium">Verified</span>
                                @endif
                                <span class="text-xs text-gray-400">{{ $c->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $c->comment }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $comments->links(data: ['scrollTo' => false]) }}</div>
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-8">No comments yet. Be the first to share your thoughts!</p>
    @endif

    {{-- Form --}}
    <form wire:submit="submit" class="space-y-4">
        <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Leave a Comment</h4>
        <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Name</label>
            <input type="text" wire:model="name" placeholder="Your name"
                   class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Comment</label>
            <textarea wire:model="comment" rows="4" placeholder="Write your comment..."
                      class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
            @error('comment') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
            Post Comment
        </button>
    </form>
</div>
