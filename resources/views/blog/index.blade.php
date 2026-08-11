<x-app-layout>
    <div class="max-w-7xl mx-auto">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">Blog</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Latest articles and updates.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($posts as $post)
                <article class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden hover:shadow-md transition-shadow">
                    @php
                        $featuredImage = $post->getMeta('_featured_image_url');
                        $imgUrl = $featuredImage ? (str_starts_with($featuredImage, '/') ? $featuredImage : \Illuminate\Support\Facades\Storage::url($featuredImage)) : null;
                    @endphp
                    @if ($imgUrl)
                        <a href="{{ route('blog.show', $post->slug) }}">
                            <img src="{{ $imgUrl }}" alt="{{ $post->title }}" class="w-full h-48 object-cover" loading="lazy">
                        </a>
                    @else
                        <div class="w-full h-48 bg-gradient-to-br from-indigo-100 to-purple-100 dark:from-indigo-900/20 dark:to-purple-900/20 flex items-center justify-center">
                            <svg class="w-12 h-12 text-indigo-300 dark:text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                    @endif

                    <div class="p-5">
                        <div class="flex items-center gap-2 text-xs text-gray-400 dark:text-gray-500 mb-2">
                            @if ($post->user)
                                <span>{{ $post->user->name }}</span>
                                <span>&middot;</span>
                            @endif
                            <span>{{ $post->published_at?->format('M d, Y') }}</span>
                            @php $views = $post->getMeta('_view_count'); @endphp
                            @if ($views)
                                <span>&middot;</span>
                                <span>{{ number_format((int) $views) }} views</span>
                            @endif
                        </div>

                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">
                            <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                {{ $post->title }}
                            </a>
                        </h2>

                        <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-3">
                            {{ $post->excerpt ?? Str::limit(strip_tags($post->content), 150) }}
                        </p>

                        <div class="mt-4">
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">
                                Read more &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-12">
                    <p class="text-gray-500 dark:text-gray-400">No posts published yet.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </div>
</x-app-layout>
