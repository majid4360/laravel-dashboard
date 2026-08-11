@php
    $redirects = \App\Models\SeoRedirect::count();
    $activeRedirects = \App\Models\SeoRedirect::where('is_active', true)->count();
    $totalHits = \App\Models\SeoRedirect::sum('hit_count');
    $products = \App\Models\Product::count();
    $posts = \App\Models\Post::count();
@endphp

<div class="bg-white dark:bg-white/[0.03] rounded-2xl border border-gray-200 dark:border-gray-800 p-5 md:p-6">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-3">SEO Overview</h3>
    <div class="grid grid-cols-2 gap-3 text-sm">
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Redirects</div><div class="font-bold text-gray-800 dark:text-white/90">{{ $activeRedirects }}<span class="text-xs text-gray-400 font-normal">/{{ $redirects }}</span></div></div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Total hits</div><div class="font-bold text-gray-800 dark:text-white/90">{{ number_format($totalHits) }}</div></div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Products</div><div class="font-bold text-gray-800 dark:text-white/90">{{ $products }}</div></div>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3"><div class="text-xs text-gray-500">Posts</div><div class="font-bold text-gray-800 dark:text-white/90">{{ $posts }}</div></div>
    </div>
    <a href="{{ route('seo.redirects') }}" class="block mt-3 text-xs text-indigo-600 hover:underline">Manage redirects →</a>
</div>
