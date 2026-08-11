<?php

namespace App\Observers;

use App\Models\Menu;
use App\Services\Cache\CacheManager;

class MenuObserver
{
    public function saved(Menu $menu): void
    {
        app(CacheManager::class)->triggerEvent('menu.saved');
    }

    public function deleted(Menu $menu): void
    {
        app(CacheManager::class)->triggerEvent('menu.saved');
    }
}
