<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheManager;
use Illuminate\Console\Command;
use InvalidArgumentException;

class CacheClearCommand extends Command
{
    protected $signature = 'cache:clear {category? : Cache category to clear, or "all"} {--all : Clear all caches}';

    protected $description = 'Clear the application cache or a specific cache category';

    public function handle(CacheManager $cache): int
    {
        $category = $this->argument('category');

        if ($this->option('all') || $category === 'all') {
            $result = $cache->clearAll();
            $this->info("Cleared all caches ({$result['files_removed']} entries) in {$result['duration_ms']}ms.");
            return self::SUCCESS;
        }

        if (!$category) {
            $this->error('Specify a category name or use --all.');
            return self::FAILURE;
        }

        try {
            $result = $cache->clear($category);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("[{$category}] cleared: {$result['files_removed']} entries removed in {$result['duration_ms']}ms.");

        return self::SUCCESS;
    }
}
