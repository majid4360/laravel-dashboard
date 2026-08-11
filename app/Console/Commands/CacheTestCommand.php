<?php

namespace App\Console\Commands;

use App\Services\Cache\CacheDriverManager;
use Illuminate\Console\Command;

class CacheTestCommand extends Command
{
    protected $signature = 'cache:test';

    protected $description = 'Test connectivity and latency for every configured cache driver';

    public function handle(CacheDriverManager $drivers): int
    {
        $rows = [];
        foreach ($drivers->available() as $store) {
            $info = $drivers->inspect($store);
            $rows[] = [
                $store,
                $info['status'],
                $info['entries'] ?? '-',
                $info['size_bytes'] !== null ? number_format($info['size_bytes']) . ' B' : '-',
                $info['latency_ms'] !== null ? $info['latency_ms'] . ' ms' : '-',
                $info['version'] ?? '-',
            ];
        }

        $this->table(['Driver', 'Status', 'Entries', 'Size', 'Latency', 'Version'], $rows);
        $this->info('Active driver: ' . $drivers->active());

        return self::SUCCESS;
    }
}
