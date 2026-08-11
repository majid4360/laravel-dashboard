<div>
    @if (!$subscriber)
        <div class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-sm text-red-800 dark:text-red-300">
            Invalid or expired unsubscribe link.
        </div>
    @elseif ($unsubscribed)
        <div class="p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg text-sm text-green-800 dark:text-green-300">
            You have been unsubscribed from our newsletter. Sorry to see you go!
        </div>
    @else
        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Unsubscribe?</h3>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                {{ $subscriber->email }} — you'll stop receiving our newsletter emails.
            </p>
            <button wire:click="confirm" class="mt-3 px-4 py-2 text-sm bg-red-600 text-white rounded-lg hover:bg-red-700">
                Confirm Unsubscribe
            </button>
        </div>
    @endif
</div>