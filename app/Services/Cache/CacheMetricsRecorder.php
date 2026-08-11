<?php

namespace App\Services\Cache;

use App\Models\CacheEntry;
use App\Models\CacheSetting;
use Illuminate\Support\Facades\DB;

/**
 * Listens to Laravel's CacheHit / CacheMissed events and buffers counters so the
 * dashboard can show real hit/miss ratios without a DB write on every cache op.
 */
class CacheMetricsRecorder
{
    protected static array $buffer = ['hits' => 0, 'misses' => 0, 'accesses' => []];

    protected static ?array $trackedKeys = null;

    protected static ?bool $enabled = null;

    public static function enabled(): bool
    {
        if (self::$enabled === null) {
            try {
                $value = DB::table('cache_settings')->where('key', 'enable_statistics')->value('value');
                self::$enabled = $value !== null ? $value === '1' : true;
            } catch (\Throwable) {
                // Tables may not exist yet during the first migrations / boot.
                self::$enabled = false;
            }
        }
        return self::$enabled;
    }

    public static function recordHit(string $key): void
    {
        if (!self::enabled()) {
            return;
        }
        self::$buffer['hits']++;
        if (self::isTracked($key)) {
            self::$buffer['accesses'][$key] = (self::$buffer['accesses'][$key] ?? 0) + 1;
        }
    }

    public static function recordMiss(): void
    {
        if (!self::enabled()) {
            return;
        }
        self::$buffer['misses']++;
    }

    public static function trackKey(string $key): void
    {
        self::loadTrackedKeys();
        self::$trackedKeys[$key] = true;
    }

    /** Cumulative totals including the current request's buffer. */
    public static function totals(): array
    {
        $hits = (int) (DB::table('cache_settings')->where('key', 'stats_total_hits')->value('value') ?? 0) + self::$buffer['hits'];
        $misses = (int) (DB::table('cache_settings')->where('key', 'stats_total_misses')->value('value') ?? 0) + self::$buffer['misses'];
        $total = $hits + $misses;

        return [
            'hits' => $hits,
            'misses' => $misses,
            'hit_rate' => self::rate($hits, $total),
            'miss_rate' => self::rate($misses, $total),
        ];
    }

    /** Persist buffered deltas to the DB and return the new cumulative totals. */
    public static function flush(): array
    {
        if (self::$buffer['hits'] > 0 || self::$buffer['misses'] > 0) {
            $hits = (int) DB::table('cache_settings')->where('key', 'stats_total_hits')->value('value') ?? 0;
            $misses = (int) DB::table('cache_settings')->where('key', 'stats_total_misses')->value('value') ?? 0;
            CacheSetting::setValue('stats_total_hits', $hits + self::$buffer['hits']);
            CacheSetting::setValue('stats_total_misses', $misses + self::$buffer['misses']);
        }

        foreach (self::$buffer['accesses'] as $key => $count) {
            CacheEntry::where('key', $key)->increment('accessed_count', $count);
        }

        self::$buffer = ['hits' => 0, 'misses' => 0, 'accesses' => []];

        return self::totals();
    }

    protected static function isTracked(string $key): bool
    {
        self::loadTrackedKeys();
        return isset(self::$trackedKeys[$key]);
    }

    protected static function loadTrackedKeys(): void
    {
        if (self::$trackedKeys === null) {
            self::$trackedKeys = CacheEntry::pluck('key')->flip()->all();
        }
    }

    protected static function rate(float $numerator, float $denominator): float
    {
        return $denominator > 0 ? round(($numerator / $denominator) * 100, 2) : 0.0;
    }
}
