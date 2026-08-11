<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="mb-4 p-3 bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300 text-sm rounded-lg">{{ session('error') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Provider Settings</h2>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delivery Provider</label>
            <select wire:model="provider" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                <option value="webpush">Web Push API (VAPID)</option>
                <option value="fcm">Firebase Cloud Messaging (FCM)</option>
                <option value="onesignal">OneSignal</option>
                <option value="simulate">Simulate (development)</option>
            </select>
            <p class="text-xs text-gray-500 mt-1">Select the channel used to deliver notifications. Web Push works with all modern browsers and installed PWAs.</p>
        </div>

        @if ($provider === 'webpush')
            <div class="space-y-4 border-t border-gray-200 dark:border-gray-800 pt-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">VAPID Keys</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">VAPID Public Key</label>
                    <textarea wire:model="vapidPublic" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">VAPID Private Key</label>
                    <textarea wire:model="vapidPrivate" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 font-mono"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">VAPID Subject (mailto: or URL)</label>
                    <input type="text" wire:model="vapidSubject" placeholder="mailto:admin@example.com" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div class="flex gap-2">
                    <button wire:click="generateVapid" class="px-3 py-2 bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-sm rounded-lg hover:bg-gray-700 dark:hover:bg-gray-200">Generate VAPID Keys</button>
                    @if ($generatedPublic && $generatedPrivate)
                        <button wire:click="useGeneratedVapid" class="px-3 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Use Generated Keys</button>
                    @endif
                </div>
                @if ($generatedPublic && $generatedPrivate)
                    <div class="p-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                        <p class="text-xs text-green-700 dark:text-green-300 mb-1">Generated keys are ready. Click "Use Generated Keys" to apply them.</p>
                    </div>
                @endif
                <p class="text-xs text-gray-500">Generate a new key pair with the button above, or use keys from your web push provider (e.g. Firebase Console, Pushpad, web-push-codelab).</p>
            </div>
        @endif

        @if ($provider === 'fcm')
            <div class="space-y-4 border-t border-gray-200 dark:border-gray-800 pt-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Firebase Cloud Messaging</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">FCM Server Key</label>
                    <input type="text" wire:model="fcmServerKey" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <p class="text-xs text-gray-500">Find this in Firebase Console &gt; Project Settings &gt; Cloud Messaging &gt; Server Key.</p>
            </div>
        @endif

        @if ($provider === 'onesignal')
            <div class="space-y-4 border-t border-gray-200 dark:border-gray-800 pt-4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">OneSignal</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">App ID</label>
                    <input type="text" wire:model="onesignalAppId" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">REST API Key</label>
                    <input type="text" wire:model="onesignalRestKey" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                </div>
                <p class="text-xs text-gray-500">Find these in OneSignal Dashboard &gt; Settings &gt; Keys &amp; IDs.</p>
            </div>
        @endif

        @if ($provider === 'simulate')
            <div class="p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
                <p class="text-xs text-amber-700 dark:text-amber-300">Simulation mode records deliveries in the database without contacting a push service. Use this during development, then switch to Web Push API or FCM for production.</p>
            </div>
        @endif

        <div class="pt-4 border-t border-gray-200 dark:border-gray-800">
            <button wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Settings</button>
        </div>
    </div>
</div>
