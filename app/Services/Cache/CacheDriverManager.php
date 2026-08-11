<?php

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CacheDriverManager
{
    /** Stores that are usable without extra PHP extensions / SDKs. */
    public const ALWAYS_AVAILABLE = ['array', 'database', 'file', 'null'];

    public function active(): string
    {
        return config('cache.default', 'database');
    }

    /** Every store defined in config/cache.php. */
    public function configured(): array
    {
        return array_keys(config('cache.stores', []));
    }

    /** Stores we can actually connect to with the installed runtime. */
    public function available(): array
    {
        $available = [];
        foreach ($this->configured() as $store) {
            if ($this->isAvailable($store)) {
                $available[] = $store;
            }
        }
        return $available;
    }

    public function isAvailable(string $store): bool
    {
        if (in_array($store, self::ALWAYS_AVAILABLE, true)) {
            return true;
        }
        return match ($store) {
            'redis' => class_exists('Redis') || class_exists(\Predis\Client::class),
            'memcached' => class_exists('Memcached'),
            'dynamodb' => class_exists(\Aws\DynamoDb\DynamoDbClient::class),
            default => false,
        };
    }

    public function inspect(string $store): array
    {
        $metrics = $this->storeMetrics($store);

        return [
            'name' => $store,
            'driver' => $store,
            'status' => $this->isAvailable($store) ? 'ok' : 'unavailable',
            'active' => $store === $this->active(),
            'entries' => $metrics['entries'] ?? null,
            'size_bytes' => $metrics['size_bytes'] ?? null,
            'memory_bytes' => $metrics['memory_bytes'] ?? null,
            'latency_ms' => $this->isAvailable($store) ? $this->latency($store) : null,
            'version' => $this->version($store),
            'config' => $this->configSummary($store),
        ];
    }

    /** Best-effort size/entry metrics for the active store. */
    public function activeMetrics(): array
    {
        return $this->storeMetrics($this->active());
    }

    public function storeMetrics(string $store): array
    {
        return match ($store) {
            'database' => $this->databaseMetrics(),
            'file' => $this->fileMetrics(),
            'redis' => $this->redisMetrics(),
            'memcached' => $this->memcachedMetrics(),
            default => ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null],
        };
    }

    protected function databaseMetrics(): array
    {
        try {
            $table = config('cache.stores.database.table', 'cache');
            $rows = DB::table($table)->selectRaw('count(*) as entries, coalesce(sum(length(value)), 0) as bytes')->first();
            return [
                'entries' => (int) ($rows->entries ?? 0),
                'size_bytes' => (int) ($rows->bytes ?? 0),
                'memory_bytes' => null,
            ];
        } catch (\Throwable $e) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
    }

    protected function fileMetrics(): array
    {
        $dir = storage_path('framework/cache/data');
        if (!is_dir($dir)) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
        $size = 0;
        $count = 0;
        foreach (File::allFiles($dir) as $file) {
            $count++;
            $size += $file->getSize();
        }
        return ['entries' => $count, 'size_bytes' => $size, 'memory_bytes' => null];
    }

    protected function redisMetrics(): array
    {
        if (!class_exists('Redis') && !class_exists(\Predis\Client::class)) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
        try {
            $conn = Cache::store('redis')->getStore()->connection();
            $info = method_exists($conn, 'info') ? $conn->info() : [];
            $db = $info['db0'] ?? null;
            $keys = null;
            $usedMemory = null;
            if (is_array($info)) {
                $usedMemory = $info['used_memory'] ?? null;
            }
            if (is_string($db) && preg_match('/keys=(\d+)/', $db, $m)) {
                $keys = (int) $m[1];
            }
            return [
                'entries' => $keys,
                'size_bytes' => null,
                'memory_bytes' => $usedMemory !== null ? (int) $usedMemory : null,
            ];
        } catch (\Throwable $e) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
    }

    protected function memcachedMetrics(): array
    {
        if (!class_exists('Memcached')) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
        try {
            $mem = Cache::store('memcached')->getStore()->getMemcached();
            $stats = $mem->getStats();
            $total = 0;
            foreach ($stats as $serverStats) {
                $total += $serverStats['bytes'] ?? 0;
            }
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => $total];
        } catch (\Throwable $e) {
            return ['entries' => null, 'size_bytes' => null, 'memory_bytes' => null];
        }
    }

    protected function latency(string $store): float
    {
        $key = 'cache_driver_latency_probe';
        $start = microtime(true);
        try {
            Cache::store($store)->put($key, 1, 5);
            Cache::store($store)->get($key);
            Cache::store($store)->forget($key);
        } catch (\Throwable $e) {
            // ignore — latency still reported
        }
        return round((microtime(true) - $start) * 1000, 2);
    }

    protected function version(string $store): ?string
    {
        return match ($store) {
            'redis' => class_exists('Redis') ? (phpversion('redis') ?: 'redis') : null,
            'memcached' => class_exists('Memcached') ? phpversion('memcached') : null,
            'dynamodb' => class_exists(\Aws\DynamoDb\DynamoDbClient::class) ? 'aws-sdk' : null,
            'database' => 'sqlite/' . (class_exists(\SQLite3::class) ? 'native' : 'pdo'),
            'file' => 'filesystem',
            default => null,
        };
    }

    protected function configSummary(string $store): array
    {
        $config = config("cache.stores.{$store}", []);
        return [
            'driver' => $config['driver'] ?? $store,
            'prefix' => config('cache.prefix'),
        ];
    }

    /**
     * Switch the active cache driver and flush old config so the change
     * takes effect immediately. Callers must gate this behind a permission.
     */
    public function switch(string $store): array
    {
        if (!$this->isAvailable($store)) {
            throw new \RuntimeException("Cache driver [{$store}] is not available on this server.");
        }

        $this->writeEnv('CACHE_STORE', $store);
        config(['cache.default' => $store]);

        try {
            \Illuminate\Support\Facades\Artisan::call('config:clear');
        } catch (\Throwable $e) {
            // config file may not be cached — that's fine
        }

        return ['status' => 'success', 'driver' => $store];
    }

    protected function writeEnv(string $key, string $value): void
    {
        $path = base_path('.env');
        if (!file_exists($path)) {
            return;
        }
        $contents = file_get_contents($path);
        $pattern = "/^{$key}=.*$/m";
        $line = "{$key}={$value}";
        $contents = preg_match($pattern, $contents)
            ? preg_replace($pattern, $line, $contents)
            : $contents . PHP_EOL . $line;
        file_put_contents($path, $contents);
    }
}
