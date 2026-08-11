<div>
    @php
        $style = $settings['style'] ?? 'default';
        $speed = $settings['animation_speed'] ?? 'normal';
        $styleClass = match ($style) {
            'bordered' => 'border border-gray-200 dark:border-gray-700 rounded-xl',
            'filled' => 'bg-gray-50 dark:bg-gray-800/50 rounded-xl',
            'minimal' => '',
            'card' => 'grid gap-4 sm:grid-cols-2',
            default => 'border border-gray-200 dark:border-gray-700 rounded-xl',
        };
        $speedMs = match ($speed) { 'fast' => 150, 'normal' => 300, 'slow' => 500, default => 300 };
        $iconStyle = $settings['icon_style'] ?? 'plus';
        $allowMultiple = ($settings['allow_multiple'] ?? '0') === '1';
        $firstOpen = ($settings['first_item_open'] ?? '0') === '1';
    @endphp

    @if (count($groups))
        <div
            x-data="faqAccordion({{ $allowMultiple ? 'true' : 'false' }}, {{ $firstOpen ? 'true' : 'false' }})"
            class="space-y-6"
        >
            @foreach ($groups as $group)
                <div class="{{ $styleClass }}">
                    @if ($group->title)
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-3 px-1">{{ $group->title }}</h3>
                    @endif
                    <div class="space-y-2">
                        @foreach ($group->activeItems as $i => $item)
                            @php
                                $isOpen = $item->is_open_default || ($i === 0 && $firstOpen);
                                $panelId = 'faq-' . $group->id . '-' . $item->id;
                            @endphp
                            <div class="{{ $style === 'card' ? 'border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden' : '' }}">
                                <button type="button"
                                    data-faq-id="{{ $loop->iteration }}"
                                    {{ $loop->first ? 'data-faq-first' : '' }}
                                    x-on:click="toggle({{ $loop->iteration }})"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left text-sm font-medium text-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <span>{{ $item->icon ? $item->icon . ' ' : '' }}{{ $item->question }}</span>
                                    @if ($iconStyle === 'chevron')
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open.has({{ $loop->iteration }}) ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    @elseif ($iconStyle === 'arrow')
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open.has({{ $loop->iteration }}) ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    @else
                                        <span class="text-gray-400 text-lg leading-none" x-text="open.has({{ $loop->iteration }}) ? '−' : '+'">+</span>
                                    @endif
                                </button>
                                <div x-show="open.has({{ $loop->iteration }})" x-cloak x-transition:enter="transition ease-out duration-{{ $speedMs }}" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="px-4 pb-3 text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $item->answer }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <script>
            function faqAccordion(multi, firstOpen) {
                return {
                    open: new Set(),
                    init() {
                        if (firstOpen && document.querySelectorAll('.faq-item-x').length > 0) {}
                        if (firstOpen) {
                            let first = document.querySelector('[data-faq-first]');
                            if (first) {
                                let id = parseInt(first.getAttribute('data-faq-id'));
                                if (!isNaN(id)) this.open.add(id);
                            }
                        }
                    },
                    toggle(id) {
                        if (this.open.has(id)) {
                            this.open.delete(id);
                        } else {
                            if (!multi) this.open.clear();
                            this.open.add(id);
                        }
                    }
                }
            }
        </script>

        {{-- FAQPage JSON-LD (built in PHP to avoid Blade parsing @ directives) --}}
        @php
            $faqJson = json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqs->map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ])->values()->toArray(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        @endphp
        <script type="application/ld+json">{!! $faqJson !!}</script>
    @endif
</div>
