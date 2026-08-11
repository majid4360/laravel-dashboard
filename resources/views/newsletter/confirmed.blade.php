<x-guest-layout>
    <div class="max-w-lg mx-auto py-12 px-4">
        <div class="p-6 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl text-center shadow-sm">
            <div class="w-12 h-12 mx-auto mb-4 flex items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30">
                <svg class="w-6 h-6 text-green-600 dark:text-green-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">You're subscribed!</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">
                Thanks for confirming, {{ $subscriber->first_name ?: $subscriber->email }}. We'll keep you updated.
            </p>
        </div>
    </div>
</x-guest-layout>