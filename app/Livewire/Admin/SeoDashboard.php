<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Seo404Log;
use App\Models\SeoMeta;
use App\Models\SeoRedirect;
use App\Models\Post;
use App\Services\Seo\SeoService;
use Livewire\Component;

class SeoDashboard extends Component
{
    public function render()
    {
        $service = app(SeoService::class);
        $health = $service->health();

        $products = Product::count();
        $posts = Post::count();
        $totalContent = $products + $posts;

        $metas = SeoMeta::get();
        $withTitle = $metas->whereNotNull('title')->count();
        $missingTitle = max(0, $totalContent - $withTitle);
        $missingDesc = max(0, $totalContent - $metas->whereNotNull('description')->count());
        $duplicateTitles = $metas->whereNotNull('title')->groupBy('title')->filter(fn ($g) => $g->count() > 1)->count();
        $duplicateDescs = $metas->whereNotNull('description')->groupBy('description')->filter(fn ($g) => $g->count() > 1)->count();
        $brokenLinks = Seo404Log::count();
        $redirects = SeoRedirect::count();
        $blocked = $metas->filter(fn ($m) => empty($m->robots['index'] ?? true))->count();
        $missingAlt = 0;

        // Score trend (last 14 days of SEO metas created/updated)
        $scoreTrend = collect(range(13, 0))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            $avg = SeoMeta::whereDate('updated_at', $date)->whereNotNull('score')->avg('score');
            return [$date->format('M d') => $avg ? round($avg) : 0];
        })->reverse();

        // content growth
        $contentGrowth = collect(range(13, 0))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            return [$date->format('M d') => Product::whereDate('created_at', $date)->count() + Post::whereDate('created_at', $date)->count()];
        })->reverse();

        // top ranking content (by SEO score)
        $topContent = SeoMeta::whereNotNull('score')->orderByDesc('score')->take(8)->get();

        return view('livewire.admin.seo-dashboard', compact(
            'health', 'totalContent', 'missingTitle', 'missingDesc', 'duplicateTitles',
            'duplicateDescs', 'brokenLinks', 'redirects', 'blocked', 'missingAlt',
            'scoreTrend', 'contentGrowth', 'topContent'
        ));
    }
}
