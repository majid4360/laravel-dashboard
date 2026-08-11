<div>
    @if (count($stories))
        <div class="flex gap-4 overflow-x-auto px-4 py-4 scrollbar-hide">
            @foreach ($stories as $story)
                @php
                    $hideDesktop = !$story['show_on_desktop'] ? 'hidden lg:hidden' : '';
                    $hideMobile = !$story['show_on_mobile'] ? 'hidden' : '';
                @endphp
                <a href="{{ $story['link'] ?: '#' }}" target="_blank"
                   class="flex flex-col items-center gap-1.5 min-w-[72px] {{ $hideDesktop }} {{ $hideMobile }}">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 p-0.5 shadow-md hover:scale-105 transition-transform">
                        <div class="w-full h-full rounded-full overflow-hidden border-2 border-white dark:border-gray-900">
                            @if ($story['image'])
                                <img src="{{ $story['image'] }}" alt="{{ $story['name'] }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-400 text-xs">No img</div>
                            @endif
                        </div>
                    </div>
                    <span class="text-xs text-gray-600 dark:text-gray-400 text-center truncate w-16">{{ $story['name'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
