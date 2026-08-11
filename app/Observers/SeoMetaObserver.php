<?php

namespace App\Observers;

use App\Models\SeoMeta;
use App\Services\Cache\CacheManager;

class SeoMetaObserver
{
    public function saved(SeoMeta $seoMeta): void
    {
        app(CacheManager::class)->triggerEvent('seo.updated');
    }

    public function deleted(SeoMeta $seoMeta): void
    {
        app(CacheManager::class)->triggerEvent('seo.updated');
    }
}
