<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Newsletter Settings</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Configure how your newsletter behaves globally — the sender identity subscribers see,
            sending throttling and retries, tracking preferences, and subscription rules.
            These defaults apply to every campaign and automation unless overridden.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Sender Details</h2>
            <p class="text-xs text-gray-500 mb-3">This is what recipients see as the from address and reply destination for every email.</p>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">From Name</label>
                    <input type="text" wire:model="fromName" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Store Name">
                    <p class="text-xs text-gray-500 mt-1">The friendly name shown next to the sender address.</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">From Email</label>
                    <input type="email" wire:model="fromEmail" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="newsletter@store.com">
                    <p class="text-xs text-gray-500 mt-1">Use a verified sending domain for best deliverability.</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Reply-To Email</label>
                    <input type="email" wire:model="replyEmail" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="hello@store.com">
                    <p class="text-xs text-gray-500 mt-1">Where subscriber replies land — keep this monitored.</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Sending</h2>
            <p class="text-xs text-gray-500 mb-3">Control delivery speed, retry behaviour, and queueing to protect your sending reputation.</p>
            <div class="space-y-3">
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="queueEnabled" class="rounded"> Use queue for sending
                </label>
                <p class="text-xs text-gray-500">Offloads sending to the queue worker for large campaigns.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Batch Size</label>
                        <input type="number" wire:model="batchSize" min="1" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Emails processed per queue job.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Rate (per minute)</label>
                        <input type="number" wire:model="ratePerMinute" min="1" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Max emails sent per minute (throttling).</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Retry Attempts</label>
                        <input type="number" wire:model="retryAttempts" min="0" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Times to retry a failed send.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Retry Delay (min)</label>
                        <input type="number" wire:model="retryDelay" min="0" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Minutes between retry attempts.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Tracking</h2>
            <p class="text-xs text-gray-500 mb-3">Enable measurement of opens, clicks, unsubscribes, and bounces to power campaign reports.</p>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="trackOpens" class="rounded"> Track email opens
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="trackClicks" class="rounded"> Track link clicks
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="trackUnsubscribes" class="rounded"> Track unsubscribes
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="trackBounces" class="rounded"> Track bounces
                </label>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">Subscription</h2>
            <p class="text-xs text-gray-500 mb-3">Rules that run when someone signs up to your list.</p>
            <div class="space-y-3">
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="doubleOptIn" class="rounded"> Double opt-in (require email confirmation)
                </label>
                <p class="text-xs text-gray-500">Sends a confirmation email first — recommended for GDPR compliance and list quality.</p>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Privacy Text</label>
                    <textarea wire:model="privacyText" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="We respect your privacy..."></textarea>
                    <p class="text-xs text-gray-500 mt-1">Shown on the subscribe form and confirmation pages to explain how data is used.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6">
        <button wire:click="save" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Settings</button>
    </div>
</div>