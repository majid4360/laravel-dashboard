<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\Cache\CacheManager;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        app(CacheManager::class)->triggerEvent('category.updated');
    }

    public function deleted(Category $category): void
    {
        app(CacheManager::class)->triggerEvent('category.updated');
    }
}
