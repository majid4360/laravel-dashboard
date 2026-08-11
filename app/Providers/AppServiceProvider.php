<?php

namespace App\Providers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Observers\BrandObserver;
use App\Observers\CategoryObserver;
use App\Observers\MenuObserver;
use App\Observers\ProductObserver;
use App\Observers\SeoMetaObserver;
use App\Services\Cache\CacheMetricsRecorder;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Product::observe(ProductObserver::class);
        Category::observe(CategoryObserver::class);
        Menu::observe(MenuObserver::class);
        Brand::observe(BrandObserver::class);
        SeoMeta::observe(SeoMetaObserver::class);

        Event::listen(CacheHit::class, fn (CacheHit $event) => CacheMetricsRecorder::recordHit($event->key));
        Event::listen(CacheMissed::class, fn (CacheMissed $event) => CacheMetricsRecorder::recordMiss());
        $this->app->terminating(fn () => CacheMetricsRecorder::flush());
    }
}
