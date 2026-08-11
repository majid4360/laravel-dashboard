<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

class CacheRestoreCommand extends Command
{
    protected $signature = 'cache:restore {file : Backup filename under storage/app/cache-backups}';

    protected $description = 'Restore cache entries from a backup file';

    public function handle(CacheManager $cache): int
    {
        try {
            $result = $cache->restore($this->argument('file'));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Restored {$result['restored']} entries.");

        return self::SUCCESS;
    }
}
