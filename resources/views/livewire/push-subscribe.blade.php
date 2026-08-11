<div>
    @if ($status)
        <div class="mb-3 p-3 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 text-sm rounded-lg">{{ $status }}</div>
    @endif

    @if ($enabled)
        <div x-data="pushSubscribe(@js($vapidPublic))">
            <template x-if="!subscribed">
                <button type="button" @click="subscribe"
                        class="w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                    Enable Push Notifications
                </button>
            </template>
            <template x-if="subscribed">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-sm text-green-700 dark:text-green-300">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Notifications enabled
                    </div>
                    <button type="button" @click="togglePrefs" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">Manage preferences</button>
                    <button type="button" @click="unsubscribe" class="text-sm text-gray-500 hover:text-red-600 hover:underline">Unsubscribe</button>
                </div>
            </template>

            <div x-show="showPrefs" x-cloak class="mt-3 p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/50">
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Notify me about</p>
                <div class="space-y-1.5">
                    @foreach ($preferenceLabels as $key => $label)
                        <label class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-400">
                            {{ $label }}
                            <input type="checkbox" wire:model="prefs.{{ $key }}" class="rounded border-gray-300 text-indigo-600">
                        </label>
                    @endforeach
                </div>
                <button type="button" @click="savePrefs" class="mt-3 w-full px-3 py-2 bg-indigo-600 text-white text-xs font-medium rounded-lg hover:bg-indigo-700">Save Preferences</button>
            </div>
        </div>
    @else
        <p class="text-xs text-gray-500 dark:text-gray-400">Push notifications are not configured yet. An administrator needs to set up VAPID keys.</p>
    @endif

    @push('scripts')
    <script>
        function pushSubscribe(vapidPublicKey) {
            return {
                subscribed: false,
                registration: null,
                subscription: null,
                token: @js($token),
                showPrefs: false,
                init() {
                    if ('serviceWorker' in navigator) {
                        navigator.serviceWorker.register('/sw.js').then((reg) => {
                            this.registration = reg;
                            return reg.pushManager.getSubscription();
                        }).then((sub) => {
                            if (sub) {
                                this.subscription = sub;
                                this.subscribed = true;
                                this.storeToken();
                            }
                        }).catch(() => {});
                    }
                },
                async subscribe() {
                    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                        alert('Push notifications are not supported in this browser.');
                        return;
                    }
                    if (!this.registration) {
                        this.registration = await navigator.serviceWorker.register('/sw.js');
                    }
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') return;

                    this.subscription = await this.registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(vapidPublicKey),
                    });
                    this.subscribed = true;
                    this.storeToken();
                },
                async storeToken() {
                    if (!this.subscription) return;
                    const payload = {
                        endpoint: this.subscription.endpoint,
                        p256dh: this.b64(this.subscription.getKey('p256dh')),
                        auth_secret: this.b64(this.subscription.getKey('auth')),
                        device_name: navigator.platform || '',
                        browser: this.browserName(),
                        os: this.osName(),
                        device_type: this.deviceType(),
                        country: '',
                        language: navigator.language,
                    };
                    const res = await fetch('/push/subscribe', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                        body: JSON.stringify(payload),
                    });
                    const data = await res.json();
                    if (data.token) {
                        this.token = data.token;
                        const cache = await caches.open('subscriber-token');
                        await cache.put('/push-token', new Response(data.token));
                    }
                },
                togglePrefs() { this.showPrefs = !this.showPrefs; },
                savePrefs() {
                    if (!this.token) return;
                    $wire.savePreferences(this.token);
                    this.showPrefs = false;
                },
                async unsubscribe() {
                    if (this.subscription) {
                        await this.subscription.unsubscribe();
                    }
                    fetch('/push/unsubscribe', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                        body: JSON.stringify({ endpoint: this.subscription ? this.subscription.endpoint : '' }),
                    });
                    this.subscribed = false;
                    this.subscription = null;
                },
                csrf() {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    return meta ? meta.getAttribute('content') : '';
                },
                b64(buffer) {
                    const bytes = new Uint8Array(buffer);
                    let binary = '';
                    for (let i = 0; i < bytes.byteLength; i++) binary += String.fromCharCode(bytes[i]);
                    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
                },
                urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const raw = atob(base64);
                    const output = new Uint8Array(raw.length);
                    for (let i = 0; i < raw.length; i++) output[i] = raw.charCodeAt(i);
                    return output;
                },
                browserName() {
                    const ua = navigator.userAgent;
                    if (ua.includes('Edg')) return 'Edge';
                    if (ua.includes('Chrome')) return 'Chrome';
                    if (ua.includes('Firefox')) return 'Firefox';
                    if (ua.includes('Safari')) return 'Safari';
                    return 'Unknown';
                },
                osName() {
                    const ua = navigator.userAgent;
                    if (ua.includes('Windows')) return 'Windows';
                    if (ua.includes('Mac')) return 'macOS';
                    if (ua.includes('Linux')) return 'Linux';
                    if (ua.includes('Android')) return 'Android';
                    if (ua.includes('iPhone') || ua.includes('iPad')) return 'iOS';
                    return 'Unknown';
                },
                deviceType() {
                    const ua = navigator.userAgent;
                    if (/(tablet|ipad|playbook|silk)/i.test(ua)) return 'tablet';
                    if (/Mobile|Android|iPhone/i.test(ua)) return 'mobile';
                    return 'desktop';
                },
            };
        }
    </script>
    @endpush
</div>
