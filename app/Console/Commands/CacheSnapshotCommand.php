<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

class CacheSnapshotCommand extends Command
{
    protected $signature = 'cache:snapshot';

    protected $description = 'Record a cache usage snapshot for the dashboard charts';

    public function handle(CacheManager $cache): int
    {
        $snapshot = $cache->snapshot();

        $this->info(sprintf(
            'Snapshot recorded: %d entries, %d bytes, hit rate %.1f%%.',
            $snapshot->entries,
            $snapshot->size_bytes,
            $snapshot->hit_rate
        ));

        return self::SUCCESS;
    }
}
