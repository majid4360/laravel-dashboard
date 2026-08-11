<div class="space-y-6">
    {{-- Ask a question --}}
    <form wire:submit="askQuestion" class="p-5 border border-gray-200 dark:border-gray-800 rounded-xl space-y-3">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Ask a Question</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-1">
                <input type="text" wire:model="qaName" placeholder="Your name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
            <div class="sm:col-span-2">
                <input type="text" wire:model="qaQuestion" placeholder="Type your question here..." class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            </div>
        </div>
        @error('qaQuestion') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">Submit Question</button>
    </form>

    {{-- Search --}}
    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input type="text" wire:model.live.debounce.300ms="qaSearch" placeholder="Search questions..." class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
    </div>

    {{-- List --}}
    @forelse ($questions as $question)
        <div class="p-4 border border-gray-200 dark:border-gray-800 rounded-xl">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-xs font-semibold text-gray-500 flex-shrink-0">
                    {{ strtoupper(substr($question->name ?? 'G', 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-800 dark:text-gray-200">{{ $question->question }}</p>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $question->name ?? 'Guest' }} · {{ $question->created_at->format('M d, Y') }}
                        @if ($question->user_id)
                            · <span class="text-green-600 dark:text-green-400">Verified Buyer</span>
                        @endif
                    </p>
                </div>
            </div>
            @if ($question->answer)
                <div class="mt-3 ml-11 p-3 bg-indigo-50/60 dark:bg-indigo-900/20 rounded-lg">
                    <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-300 mb-1">Store Answer</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $question->answer }}</p>
                </div>
            @endif
            <button type="button" wire:click="helpful({{ $question->id }})" class="mt-3 ml-11 text-xs text-gray-500 hover:text-indigo-600">
                👍 Helpful ({{ $question->helpful_votes }})
            </button>
        </div>
    @empty
        <p class="text-sm text-gray-500 text-center py-8">No questions yet. Ask the first question!</p>
    @endforelse

    <div>{{ $questions->links(data: ['scrollTo' => false]) }}</div>
</div>
