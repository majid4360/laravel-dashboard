<?php

namespace App\Observers;

use App\Models\Brand;
use App\Services\Cache\CacheManager;

class BrandObserver
{
    public function saved(Brand $brand): void
    {
        app(CacheManager::class)->triggerEvent('brand.updated');
    }

    public function deleted(Brand $brand): void
    {
        app(CacheManager::class)->triggerEvent('brand.updated');
    }
}
