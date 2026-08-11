<?php

namespace App\Services\Cache;

use App\Models\CacheEntry;
use Illuminate\Support\Facades\Cache;

/**
 * Snapshots cached values before a destructive clear so they can be restored.
 */
class CacheBackupService
{
    public function backup(): array
    {
        $dir = storage_path('app/cache-backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $entries = CacheEntry::all()->map(function (CacheEntry $entry) {
            $value = null;
            try {
                $value = Cache::get($entry->key);
            } catch (\Throwable $e) {
                $value = null;
            }
            return [
                'key' => $entry->key,
                'category' => $entry->category,
                'value' => $value,
                'ttl' => $entry->expires_at ? max(0, $entry->expires_at->getTimestamp() - time()) : null,
            ];
        })->reject(fn ($e) => $e['value'] === null)->values()->all();

        $file = "cache_backup_" . date('Ymd_His') . ".json";
        file_put_contents($dir . '/' . $file, json_encode($entries, JSON_PRETTY_PRINT));

        return ['file' => $file, 'entries' => count($entries), 'path' => $dir . '/' . $file];
    }

    public function restore(string $file): int
    {
        $path = storage_path('app/cache-backups/' . basename($file));
        if (!is_file($path)) {
            throw new \RuntimeException("Backup file [{$file}] not found.");
        }

        $entries = json_decode(file_get_contents($path), true) ?? [];
        $restored = 0;

        foreach ($entries as $entry) {
            $key = $entry['key'] ?? null;
            $value = $entry['value'] ?? null;
            if ($key === null || $value === null) {
                continue;
            }
            $ttl = (int) ($entry['ttl'] ?? 300);
            Cache::put($key, $value, $ttl);
            app(CacheManager::class)->registerEntry($entry['category'] ?? 'app', $key, $value, $ttl);
            $restored++;
        }

        return $restored;
    }

    public function list(): array
    {
        $dir = storage_path('app/cache-backups');
        if (!is_dir($dir)) {
            return [];
        }
        $files = array_values(array_filter(scandir($dir), fn ($f) => str_ends_with($f, '.json')));
        sort($files);

        return array_map(function ($file) use ($dir) {
            return [
                'file' => $file,
                'size' => filesize($dir . '/' . $file),
                'modified' => filemtime($dir . '/' . $file),
            ];
        }, $files);
    }
}
