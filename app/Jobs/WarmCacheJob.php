<?php

namespace App\Jobs;

use App\Services\Cache\CacheManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class WarmCacheJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?string $category = null,
    ) {
    }

    public function handle(CacheManager $cache): void
    {
        $cache->warm($this->category);
    }
}
