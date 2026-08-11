<div>
    @if ($enabled)
        <div x-data="pwaInstall(@js($afterVisits), @js($afterSeconds), @js($reminderInterval), @js($title), @js($message), @js($buttonText))">
            <div x-show="showBanner" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                 class="fixed bottom-4 right-4 z-[450] w-full max-w-sm bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden"
                 style="display:none;">
                <div class="flex items-center gap-3 p-4">
                    <div class="w-12 h-12 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="title"></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5" x-text="message"></p>
                    </div>
                    <button type="button" @click="dismiss" class="text-gray-400 hover:text-gray-600 flex-shrink-0">&times;</button>
                </div>
                <div class="flex gap-2 px-4 pb-4">
                    <button type="button" @click="install"
                            class="flex-1 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors" x-text="buttonText"></button>
                    <button type="button" @click="dismiss" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg">Not now</button>
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
            function pwaInstall(afterVisits, afterSeconds, reminderInterval, title, message, buttonText) {
                return {
                    showBanner: false,
                    deferredPrompt: null,
                    installEvent: null,
                    title,
                    message,
                    buttonText,
                    visitKey: 'pwa_visits',
                    dismissedKey: 'pwa_prompt_dismissed',
                    installedKey: 'pwa_installed',
                    init() {
                        if (window.matchMedia('(display-mode: standalone)').matches) {
                            localStorage.setItem(this.installedKey, '1');
                            this.track('install', { install_source: 'standalone' });
                            return;
                        }
                        if (localStorage.getItem(this.installedKey) === '1') return;

                        // visit counting
                        let visits = parseInt(localStorage.getItem(this.visitKey) || '0', 10);
                        visits++;
                        localStorage.setItem(this.visitKey, String(visits));

                        // install event listener
                        window.addEventListener('beforeinstallprompt', (e) => {
                            e.preventDefault();
                            this.deferredPrompt = e;
                            this.maybeShow();
                        });

                        // auto-show after seconds
                        setTimeout(() => this.maybeShow(), afterSeconds * 1000);

                        // reminder interval re-show
                        const dismissed = parseInt(localStorage.getItem(this.dismissedKey) || '0', 10);
                        if (dismissed) {
                            const daysSince = Math.floor((Date.now() - dismissed) / 86400000);
                            if (daysSince >= reminderInterval) {
                                setTimeout(() => this.maybeShow(true), 5000);
                            }
                        }
                    },
                    maybeShow(force = false) {
                        if (this.showBanner) return;
                        if (localStorage.getItem(this.installedKey) === '1') return;
                        const visits = parseInt(localStorage.getItem(this.visitKey) || '0', 10);
                        if (this.deferredPrompt || force || visits >= afterVisits) {
                            this.showBanner = true;
                            this.track('prompt_shown');
                        }
                    },
                    async install() {
                        this.showBanner = false;
                        this.track('prompt_accepted', { install_source: 'banner' });
                        if (this.deferredPrompt) {
                            this.deferredPrompt.prompt();
                            const choice = await this.deferredPrompt.userChoice;
                            this.deferredPrompt = null;
                            if (choice.outcome === 'accepted') {
                                localStorage.setItem(this.installedKey, '1');
                                this.track('install', { install_source: 'banner' });
                                // notify service worker
                                const reg = await navigator.serviceWorker?.getRegistration();
                                reg?.active?.postMessage({ type: 'INSTALLED', data: this.deviceInfo() });
                            }
                        }
                    },
                    dismiss() {
                        this.showBanner = false;
                        localStorage.setItem(this.dismissedKey, String(Date.now()));
                        this.track('prompt_dismissed');
                    },
                    track(event, data = {}) {
                        fetch('/pwa/usage', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                            body: JSON.stringify(Object.assign({ event, path: window.location.pathname }, this.deviceInfo(), data)),
                        }).catch(() => {});
                    },
                    deviceInfo() {
                        return {
                            device_type: this.deviceType(),
                            os: this.osName(),
                            browser: this.browserName(),
                            language: navigator.language,
                            screen_resolution: screen.width + 'x' + screen.height,
                        };
                    },
                    csrf() {
                        const meta = document.querySelector('meta[name="csrf-token"]');
                        return meta ? meta.getAttribute('content') : '';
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
    @endif
</div>
