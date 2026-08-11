<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

/**
 * Driven by the scheduler every minute. Runs the DB-configured cleanup schedule,
 * applies smart rules, records a snapshot, and evaluates health notifications.
 */
class CacheTickCommand extends Command
{
    protected $signature = 'cache:tick';

    protected $description = 'Run the configured cache maintenance schedule';

    public function handle(CacheManager $cache): int
    {
        $cache->runScheduledTick();
        $this->info('Cache tick completed.');

        return self::SUCCESS;
    }
}
