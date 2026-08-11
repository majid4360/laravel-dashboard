<?php

namespace App\Services\Cache;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Product;
use App\Models\Role;
use App\Services\Seo\SeoService;

/**
 * Rebuilds important caches after a clear so the first visitor request stays fast.
 */
class CacheWarmingService
{
    public function __construct(private CacheManager $cache)
    {
    }

    public function warm(string $category): void
    {
        match ($category) {
            'menu' => $this->warmMenus(),
            'widget', 'homepage' => $this->warmWidgets(),
            'product' => $this->warmProducts(),
            'category' => $this->warmCategories(),
            'brand' => $this->warmBrands(),
            'settings' => $this->warmSettings(),
            'seo' => $this->warmSeo(),
            'permission' => $this->warmPermissions(),
            default => null,
        };
    }

    public function warmMenus(): void
    {
        foreach (Menu::where('status', 'active')->get() as $menu) {
            $this->cache->remember(
                'menu',
                "menu.{$menu->slug}",
                $this->ttl(),
                fn () => $menu->rootItems()->with('children')->orderBy('sort_order')->get()->toArray()
            );
        }
    }

    public function warmWidgets(): void
    {
        $this->cache->remember('widget', 'widget.featured_products', $this->ttl(), fn () => Product::with('brand')
            ->where('status', 'published')->where('featured', true)
            ->orderByDesc('views')->take(8)->get()->toArray());

        $this->cache->remember('widget', 'widget.popular_products', $this->ttl(), fn () => Product::with('brand')
            ->where('status', 'published')
            ->orderByDesc('sold_count')->take(8)->get()->toArray());

        $this->cache->remember('widget', 'widget.new_products', $this->ttl(), fn () => Product::with('brand')
            ->where('status', 'published')
            ->orderByDesc('created_at')->take(8)->get()->toArray());

        $this->cache->remember('widget', 'widget.categories', $this->ttl(), fn () => Category::withCount('products')
            ->where('status', 'active')->orderByDesc('products_count')->take(12)->get()->toArray());
    }

    public function warmProducts(): void
    {
        $this->cache->remember('product', 'product.featured', $this->ttl(), fn () => Product::where('status', 'published')
            ->where('featured', true)->take(20)->get()->toArray());

        $this->cache->remember('product', 'product.popular', $this->ttl(), fn () => Product::where('status', 'published')
            ->orderByDesc('sold_count')->take(20)->get()->toArray());

        $this->cache->remember('product', 'product.latest', $this->ttl(), fn () => Product::where('status', 'published')
            ->orderByDesc('created_at')->take(20)->get()->toArray());
    }

    public function warmCategories(): void
    {
        $this->cache->remember('category', 'category.tree', $this->ttl(), fn () => Category::withCount('products')
            ->orderBy('sort_order')->get()->toArray());
    }

    public function warmBrands(): void
    {
        $this->cache->remember('brand', 'brand.list', $this->ttl(), fn () => Brand::orderBy('name')->get()->toArray());
    }

    public function warmSettings(): void
    {
        foreach ([
            \App\Models\Setting::class,
            \App\Models\StoreSetting::class,
            \App\Models\AppearanceSetting::class,
            \App\Models\PwaSetting::class,
            \App\Models\SeoSetting::class,
            \App\Models\PushSetting::class,
            \App\Models\FaqSetting::class,
            \App\Models\AppointmentSetting::class,
        ] as $model) {
            $method = method_exists($model, 'getValue') ? 'getValue' : 'get';
            foreach ($model::all() as $row) {
                $model::{$method}($row->key);
            }
        }
    }

    public function warmSeo(): void
    {
        $this->cache->remember('seo', 'seo.sitemap', $this->ttl(), fn () => app(SeoService::class)->sitemapEntries());
    }

    public function warmPermissions(): void
    {
        foreach (Role::all() as $role) {
            $this->cache->remember(
                'permission',
                "role.perms.{$role->id}",
                $this->ttl(),
                fn () => $role->permissions()->pluck('route_name')->all()
            );
        }
    }

    protected function ttl(): int
    {
        return (int) \App\Models\CacheSetting::getValue('default_ttl', 300);
    }
}
