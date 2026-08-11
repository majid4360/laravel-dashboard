<?php

namespace App\Jobs;

use App\Services\Cache\CacheManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ClearCacheJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $category,
        public array $options = [],
    ) {
    }

    public function handle(CacheManager $cache): void
    {
        $cache->clear($this->category, $this->options);
    }
}
