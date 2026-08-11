<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheSetting;
use Livewire\Component;

class CacheWarming extends Component
{
    use CacheActions;

    public bool $warmHomepage = true;
    public bool $warmCategories = true;
    public bool $warmFeatured = true;
    public bool $warmPopular = true;
    public bool $warmProductPages = true;
    public bool $warmMenus = true;
    public bool $warmSettings = true;
    public bool $warmSitemap = true;

    public function mount(): void
    {
        $s = $this->cache()->settings();
        $this->warmHomepage = ($s['warm_homepage'] ?? '1') === '1';
        $this->warmCategories = ($s['warm_categories'] ?? '1') === '1';
        $this->warmFeatured = ($s['warm_featured_products'] ?? '1') === '1';
        $this->warmPopular = ($s['warm_popular_products'] ?? '1') === '1';
        $this->warmProductPages = ($s['warm_product_pages'] ?? '1') === '1';
        $this->warmMenus = ($s['warm_menus'] ?? '1') === '1';
        $this->warmSettings = ($s['warm_settings'] ?? '1') === '1';
        $this->warmSitemap = ($s['warm_sitemap'] ?? '1') === '1';
    }

    public function save(): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        $this->cache()->setMany([
            'warm_homepage' => $this->warmHomepage ? '1' : '0',
            'warm_categories' => $this->warmCategories ? '1' : '0',
            'warm_featured_products' => $this->warmFeatured ? '1' : '0',
            'warm_popular_products' => $this->warmPopular ? '1' : '0',
            'warm_product_pages' => $this->warmProductPages ? '1' : '0',
            'warm_menus' => $this->warmMenus ? '1' : '0',
            'warm_settings' => $this->warmSettings ? '1' : '0',
            'warm_sitemap' => $this->warmSitemap ? '1' : '0',
        ]);
        $this->toast('Warming targets saved.');
    }

    public function warmNow(string $category): void
    {
        if ($this->failIfNotAllowed('warm')) {
            return;
        }
        $result = $this->cache()->warm($category ?: null);
        $this->toast('Warming completed: ' . implode(', ', $result['targets'] ?? []));
    }

    public function render()
    {
        $lastWarm = CacheSetting::getValue('last_warm_at');
        return view('livewire.admin.cache.cache-warming', compact('lastWarm'));
    }
}
