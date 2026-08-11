<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductMeta;
use App\Services\Cache\CacheManager;

class ProductObserver
{
    public function creating(Product $product): void
    {
        if (!$product->user_id) {
            $product->user_id = auth()?->id();
        }
    }

    public function created(Product $product): void
    {
        if (!$product->meta()->exists()) {
            $product->meta()->create([]);
        }
        app(CacheManager::class)->triggerEvent('product.created');
        $this->notifyTorob($product);
    }

    public function updated(Product $product): void
    {
        app(CacheManager::class)->triggerEvent('product.updated');
        $this->notifyTorob($product);
    }

    /**
     * Real-time Torob Product Webhook (queued, batched at 100/max per Torob spec).
     */
    private function notifyTorob(Product $product): void
    {
        \App\Models\TorobShopSetting::isEnabled()
            ? \App\Jobs\NotifyTorobProductUpdated::dispatch($product)
            : null;
    }

    public function deleted(Product $product): void
    {
        app(CacheManager::class)->triggerEvent('product.deleted');
    }
}
