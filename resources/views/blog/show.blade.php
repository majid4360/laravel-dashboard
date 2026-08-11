<x-app-layout>
    <div class="max-w-3xl mx-auto">
        <article>
            @php
                $featuredImage = $post->getMeta('_featured_image_url');
                $imgUrl = $featuredImage ? (str_starts_with($featuredImage, '/') ? $featuredImage : \Illuminate\Support\Facades\Storage::url($featuredImage)) : null;
            @endphp
            @if ($imgUrl)
                <img src="{{ $imgUrl }}" alt="{{ $post->title }}" class="w-full h-64 sm:h-80 object-cover rounded-xl mb-8 shadow-sm">
            @endif

            <div class="flex items-center gap-3 text-sm text-gray-400 dark:text-gray-500 mb-4">
                @if ($post->user)
                    <span>{{ $post->user->name }}</span>
                    <span>&middot;</span>
                @endif
                <span>{{ $post->published_at?->format('F d, Y') }}</span>
                @php
                    $views = $post->getMeta('_view_count');
                    $seoTitle = $post->getMeta('_seo_title');
                @endphp
                @if ($views)
                    <span>&middot;</span>
                    <span>{{ number_format((int) $views) }} views</span>
                @endif
            </div>

            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 dark:text-gray-100 mb-6">{{ $seoTitle ?? $post->title }}</h1>

            @if ($post->excerpt)
                <p class="text-lg text-gray-600 dark:text-gray-400 mb-8 leading-relaxed">{{ $post->excerpt }}</p>
            @endif

            <div class="prose prose-gray dark:prose-invert max-w-none">
                {!! nl2br(e($post->content)) !!}
            </div>

            @php $allowComments = $post->getMeta('_allow_comments'); @endphp
            @if ($allowComments !== '0')
                <div class="mt-12 pt-8 border-t border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-6">Comments</h3>
                    <livewire:post-comments :post-id="$post->id" />
                </div>
            @endif

            <div class="mt-8">
                <a href="{{ route('blog.index') }}" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300">&larr; Back to Blog</a>
            </div>
        </article>
    </div>
</x-app-layout>
