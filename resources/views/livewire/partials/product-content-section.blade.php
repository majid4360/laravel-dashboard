<div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
        @if ($section->icon)
            <span class="mr-2">{{ $section->icon }}</span>
        @endif
        {{ $section->title }}
    </h2>

    @if ($section->type === 'specifications')
        @if ($section->items->count())
            <div class="border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach ($section->items as $item)
                            <tr>
                                <td class="px-4 py-2.5 bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-medium w-1/3">{{ $item->key }}</td>
                                <td class="px-4 py-2.5 text-gray-800 dark:text-gray-200">{{ $item->value }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    @elseif ($section->type === 'pros_cons')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-sm font-semibold text-green-600 dark:text-green-400 mb-2">Advantages</h3>
                <ul class="space-y-1.5">
                    @foreach ($section->items->where('key', 'pros') as $item)
                        <li class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                            <svg class="w-4 h-4 text-green-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            {{ $item->value }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-2">Disadvantages</h3>
                <ul class="space-y-1.5">
                    @foreach ($section->items->where('key', 'cons') as $item)
                        <li class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                            <svg class="w-4 h-4 text-red-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                            {{ $item->value }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

    @elseif ($section->type === 'package_contents')
        @if ($section->items->count())
            <ul class="space-y-1.5">
                @foreach ($section->items as $item)
                    <li class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <svg class="w-4 h-4 text-indigo-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ $item->value }}
                    </li>
                @endforeach
            </ul>
        @endif

    @elseif ($section->type === 'ratings' || $section->type === 'review_criteria')
        @if ($section->items->count())
            <div class="border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach ($section->items as $item)
                            <tr>
                                <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300 font-medium">{{ $item->key }}</td>
                                <td class="px-4 py-2.5 text-gray-800 dark:text-gray-200 w-40">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                            <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, (float) $item->value) }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $item->value }}/10</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    @elseif ($section->type === 'downloads')
        @if ($section->media->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($section->media as $media)
                    <a href="{{ $media->file_path ? Storage::url($media->file_path) : $media->url }}" target="_blank"
                       class="flex items-center gap-3 p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-400 hover:bg-indigo-50/50 dark:hover:bg-indigo-900/10 transition-colors">
                        <svg class="w-6 h-6 text-indigo-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $media->title ?: ($media->description ?: 'Download') }}</span>
                    </a>
                @endforeach
            </div>
        @endif

    @elseif ($section->type === 'media')
        @if ($section->media->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($section->media as $media)
                    @if ($media->type === 'youtube' || $media->type === 'vimeo')
                        <div class="aspect-video rounded-lg overflow-hidden bg-black">
                            @if ($media->type === 'youtube')
                                <iframe class="w-full h-full" src="https://www.youtube.com/embed/{{ preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]+)/', $media->url, $m) ? $m[1] : $media->url }}" frameborder="0" allowfullscreen></iframe>
                            @else
                                <iframe class="w-full h-full" src="https://player.vimeo.com/video/{{ preg_match('/vimeo\.com\/(\d+)/', $media->url, $m) ? $m[1] : $media->url }}" frameborder="0" allowfullscreen></iframe>
                            @endif
                        </div>
                    @elseif ($media->file_path)
                        <div class="rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 aspect-video">
                            <img src="{{ Storage::url($media->file_path) }}" alt="{{ $media->title }}" class="w-full h-full object-cover" loading="lazy">
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

    @elseif ($section->type === 'faq')
        @if ($section->items->count())
            <div class="space-y-3" x-data="{ open: null }">
                @foreach ($section->items as $i => $item)
                    <div class="border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden">
                        <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex items-center justify-between px-4 py-3 text-sm font-medium text-gray-800 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
                            {{ $item->key }}
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open === {{ $i }} ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak class="px-4 pb-4 text-sm text-gray-600 dark:text-gray-400">{{ $item->value }}</div>
                    </div>
                @endforeach
            </div>
        @endif

    @elseif ($section->type === 'warranty')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600 dark:text-gray-400">
            @foreach ($section->items as $item)
                <div class="flex items-start gap-2">
                    <svg class="w-4 h-4 text-indigo-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span><span class="font-medium text-gray-800 dark:text-gray-200">{{ $item->key }}:</span> {{ $item->value }}</span>
                </div>
            @endforeach
        </div>

    @else
        {{-- generic rich text --}}
        @foreach ($section->items as $item)
            <div class="mb-3 text-sm text-gray-600 dark:text-gray-400">
                @if ($item->key)
                    <p class="font-medium text-gray-800 dark:text-gray-200 mb-0.5">{{ $item->key }}</p>
                @endif
                <p>{!! $item->value !!}</p>
            </div>
        @endforeach
        @if ($section->media->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($section->media as $media)
                    @if ($media->file_path)
                        <div class="rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 aspect-video">
                            <img src="{{ Storage::url($media->file_path) }}" alt="{{ $media->title }}" class="w-full h-full object-cover" loading="lazy">
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    @endif
</div>
