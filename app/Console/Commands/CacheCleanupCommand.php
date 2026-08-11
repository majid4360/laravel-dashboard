<?php

namespace App\Console\Commands;

use App\Models\CacheLog;
use App\Models\CacheSnapshot;
use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;

class CacheCleanupCommand extends Command
{
    protected $signature = 'cache:cleanup';

    protected $description = 'Remove expired cache entries and prune old logs/snapshots';

    public function handle(CacheManager $cache): int
    {
        $expired = $cache->clearExpired();

        $logsPruned = $this->prune(CacheLog::query(), 5000);
        $snapshotsPruned = $this->prune(CacheSnapshot::query(), 720);

        $this->info("Removed {$expired} expired entries, pruned {$logsPruned} logs and {$snapshotsPruned} snapshots.");

        return self::SUCCESS;
    }

    protected function prune(\Illuminate\Database\Eloquent\Builder $query, int $keep): int
    {
        $boundaryId = (clone $query)->orderByDesc('id')->skip($keep)->take(1)->value('id');
        if (!$boundaryId) {
            return 0;
        }
        return $query->where('id', '<', $boundaryId)->delete();
    }
}
