<?php

namespace Database\Seeders;

use App\Models\CacheServer;
use App\Models\CacheSetting;
use App\Models\CacheSmartRule;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CacheSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureApiToken();
        $this->registerCurrentServer();
        $this->seedSmartRules();
        $this->appendSidebarMenu();
    }

    protected function ensureApiToken(): void
    {
        if (CacheSetting::getValue('api_token', '') === '') {
            CacheSetting::setValue('api_token', 'cache_' . Str::random(40));
        }
    }

    protected function registerCurrentServer(): void
    {
        CacheServer::firstOrCreate(
            ['hostname' => gethostname()],
            [
                'name' => gethostname(),
                'driver' => config('cache.default', 'database'),
                'status' => 'ok',
                'last_seen_at' => now(),
            ]
        );
    }

    protected function seedSmartRules(): void
    {
        $rules = [
            'product.created' => ['product', 'search', 'widget', 'seo'],
            'product.updated' => ['product', 'search', 'widget'],
            'product.deleted' => ['product', 'search', 'widget', 'seo'],
            'category.updated' => ['category', 'widget'],
            'menu.saved' => ['menu'],
            'brand.updated' => ['brand'],
            'seo.updated' => ['seo', 'widget'],
        ];

        foreach ($rules as $event => $types) {
            CacheSmartRule::updateOrCreate(
                ['event' => $event],
                ['cache_types' => $types, 'is_enabled' => true]
            );
        }
    }

    /**
     * Append the CACHE nav group for installs whose sidebar was seeded before
     * the Cache Management section existed.
     */
    protected function appendSidebarMenu(): void
    {
        $menu = Menu::where('slug', 'dashboard-sidebar')->first();
        if (!$menu) {
            return;
        }

        $hasCacheGroup = $menu->items()
            ->where('type', 'heading')
            ->where('title', 'CACHE')
            ->exists();

        if ($hasCacheGroup) {
            return;
        }

        $heading = $menu->items()->create([
            'parent_id' => null,
            'title' => 'CACHE',
            'type' => 'heading',
            'sort_order' => $menu->items()->max('sort_order') + 1,
        ]);

        $children = [
            'Cache Dashboard' => ['cache.dashboard', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            'Categories' => ['cache.categories', 'M4 5a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm0 8a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm0 8a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2z'],
            'Explorer' => ['cache.explorer', 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
            'Drivers' => ['cache.drivers', 'M4 7v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7c0-1.657-3.582-3-8-3s-8 1.343-8 3zm0 0c0 1.657 3.582 3 8 3s8-1.343 8-3'],
            'Performance' => ['cache.performance', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            'Schedule' => ['cache.schedule', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            'Smart Rules' => ['cache.rules', 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z'],
            'Warming' => ['cache.warming', 'M13 10V3L4 14h7v7l9-11h-7z'],
            'Cache Logs' => ['cache.logs', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            'Notifications' => ['cache.notifications', 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
            'Servers' => ['cache.servers', 'M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01'],
            'Cache Settings' => ['cache.settings', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
        ];

        foreach ($children as $title => [$route, $icon]) {
            $menu->items()->create([
                'parent_id' => $heading->id,
                'title' => $title,
                'type' => 'route',
                'url' => $route,
                'icon' => $icon,
                'sort_order' => $heading->children()->count(),
            ]);
        }
    }
}
