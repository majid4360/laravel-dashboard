<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

class CacheWarmCommand extends Command
{
    protected $signature = 'cache:warm {--category= : Only warm a specific category}';

    protected $description = 'Rebuild important caches so first requests stay fast';

    public function handle(CacheManager $cache): int
    {
        $category = $this->option('category');
        $result = $cache->warm($category ?: null);

        if ($result['status'] === 'skipped') {
            $this->warn('Cache warming is disabled.');
            return self::FAILURE;
        }

        $this->info('Warmed: ' . implode(', ', $result['targets']));
        return self::SUCCESS;
    }
}
