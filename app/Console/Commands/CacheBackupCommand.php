<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

class CacheBackupCommand extends Command
{
    protected $signature = 'cache:backup';

    protected $description = 'Create a backup of the current cache entries';

    public function handle(CacheManager $cache): int
    {
        $result = $cache->backup();

        $this->info("Backed up {$result['entries']} entries to {$result['path']}");

        return self::SUCCESS;
    }
}
