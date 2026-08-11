<div>
    @foreach ($popups as $popup)
        <div
            x-data="popupController({{ json_encode($popup) }})"
            x-show="visible"
            x-cloak
            class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
            style="display: none;"
            wire:key="popup-{{ $popup['id'] }}"
        >
            <div @click.away="dismiss()" class="relative w-full max-w-lg bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                <button @click="dismiss()" class="absolute top-3 right-3 z-10 w-8 h-8 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">&times;</button>

                @if ($popup['image'])
                    <div class="w-full h-48 overflow-hidden">
                        <img src="{{ $popup['image'] }}" alt="{{ $popup['name'] }}" class="w-full h-full object-cover">
                    </div>
                @endif

                <div class="p-6 text-center">
                    @if ($popup['style'] === 'exit_website')
                        <div class="mx-auto w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </div>
                    @elseif ($popup['style'] === 'advertisement')
                        <div class="mx-auto w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                        </div>
                    @elseif ($popup['style'] === 'contact_form')
                        <div class="mx-auto w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        </div>
                    @else
                        <div class="mx-auto w-12 h-12 bg-indigo-100 dark:bg-indigo-900/30 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    @endif

                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">{{ $popup['name'] }}</h3>

                    @if ($popup['description'])
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">{{ $popup['description'] }}</p>
                    @endif

                    @if ($popup['button_text'] && $popup['button_url'])
                        <a href="{{ $popup['button_url'] }}" target="_blank"
                           class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-white rounded-lg
                           {{ $popup['style'] === 'exit_website' ? 'bg-red-600 hover:bg-red-700' : ($popup['style'] === 'advertisement' ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-indigo-600 hover:bg-indigo-700') }}">
                            {{ $popup['button_text'] }}
                        </a>
                    @endif

                    <div class="mt-4">
                        <button @click="dismiss()" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">Dismiss</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        function popupController(popup) {
            return {
                visible: false,
                dismissed: false,

                init() {
                    if (popup.trigger_type === 'on_load') {
                        setTimeout(() => this.show(), (popup.trigger_delay || 0) * 1000);
                    } else if (popup.trigger_type === 'on_scroll') {
                        this.handleScroll(popup);
                    } else if (popup.trigger_type === 'on_exit') {
                        document.addEventListener('mouseleave', (e) => {
                            if (e.clientY <= 0) this.show();
                        }, { once: true });
                    } else if (popup.trigger_type === 'after_time') {
                        setTimeout(() => this.show(), (popup.trigger_delay || 0) * 1000);
                    }
                },

                handleScroll(popup) {
                    let fired = false;
                    window.addEventListener('scroll', () => {
                        if (fired) return;
                        const scrollPct = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
                        const dir = popup.scroll_direction || 'down';
                        if (dir === 'down' && scrollPct >= (popup.scroll_percent || 50)) {
                            fired = true;
                            this.show();
                        } else if (dir === 'up' && (100 - scrollPct) >= (popup.scroll_percent || 50)) {
                            fired = true;
                            this.show();
                        }
                    });
                },

                show() {
                    if (this.dismissed) return;
                    const storageKey = 'popup_dismissed_' + popup.id;
                    if (localStorage.getItem(storageKey)) return;
                    if (popup.session_time > 0) {
                        const timer = localStorage.getItem('popup_session_' + popup.id);
                        if (timer) {
                            const elapsed = (Date.now() - parseInt(timer)) / 60000;
                            if (elapsed < popup.session_time) return;
                        }
                        localStorage.setItem('popup_session_' + popup.id, Date.now().toString());
                    }
                    this.visible = true;
                },

                dismiss() {
                    this.visible = false;
                    this.dismissed = true;
                    if (popup.session_time > 0) {
                        localStorage.setItem('popup_dismissed_' + popup.id, '1');
                    }
                }
            }
        }
    </script>
</div>
