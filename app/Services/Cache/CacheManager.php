<?php

namespace App\Services\Cache;

use App\Models\CacheEntry;
use App\Models\CacheLog;
use App\Models\CacheSetting;
use App\Models\CacheSmartRule;
use App\Models\CacheSnapshot;
use Cron\CronExpression;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CacheManager
{
    public function __construct(
        protected CacheDriverManager $drivers,
        protected CacheBackupService $backup,
        protected CacheNotifier $notifier,
    ) {
    }

    // ------------------------------------------------------------------
    // Settings
    // ------------------------------------------------------------------

    public function settings(): array
    {
        return CacheSetting::allSettings();
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return CacheSetting::getValue($key, $default);
    }

    public function setSetting(string $key, mixed $value): void
    {
        CacheSetting::setValue($key, $value);
    }

    public function setMany(array $values): void
    {
        CacheSetting::setMany($values);
    }

    // ------------------------------------------------------------------
    // Category manifest
    // ------------------------------------------------------------------

    public function categories(): array
    {
        return [
            $this->cat('app', 'Application Cache', 'Built-in', 'Clears the entire active cache store.', 'flush', ['view', 'clear', 'refresh']),
            $this->cat('config', 'Configuration Cache', 'Built-in', 'Laravel configuration cache.', 'artisan', ['clear', 'refresh'], ['config:clear'], ['config:cache']),
            $this->cat('route', 'Route Cache', 'Built-in', 'Laravel compiled route cache.', 'artisan', ['clear', 'refresh'], ['route:clear'], ['route:cache']),
            $this->cat('view', 'View Cache', 'Built-in', 'Compiled Blade templates.', 'artisan', ['view', 'clear', 'refresh'], ['view:clear'], ['view:cache']),
            $this->cat('event', 'Event Cache', 'Built-in', 'Laravel event discovery cache.', 'artisan', ['clear', 'refresh'], ['event:clear'], ['event:cache']),
            $this->cat('package', 'Package Cache', 'Built-in', 'Package auto-discovery manifest.', 'package', ['clear', 'refresh']),
            $this->cat('translation', 'Translation Cache', 'Built-in', 'Compiled language files.', 'artisan', ['clear', 'refresh'], ['translation:clear'], ['translation:cache']),
            $this->cat('session', 'Session Cache', 'System', 'Active / expired sessions in the sessions table.', 'session', ['clear', 'refresh']),
            $this->cat('queue', 'Queue Cache', 'System', 'Pending / failed queue jobs.', 'queue', ['clear', 'refresh']),
            $this->cat('image', 'Image Cache', 'System', 'Generated image variants under /storage/images.', 'files', ['clear'], pattern: '/_(small|medium|large)\\.(webp|jpg|jpeg|png)$/i'),
            $this->cat('thumbnail', 'Thumbnail Cache', 'System', 'Generated _small thumbnails only.', 'files', ['clear'], pattern: '/_small\\./i'),
            $this->cat('product', 'Product Cache', 'Store', 'Cached product collections and page data.', 'registry', ['view', 'clear', 'refresh'], keyPrefix: 'product:'),
            $this->cat('category', 'Category Cache', 'Store', 'Cached category trees and counts.', 'registry', ['view', 'clear', 'refresh'], keyPrefix: 'category:'),
            $this->cat('brand', 'Brand Cache', 'Store', 'Cached brand listings.', 'registry', ['view', 'clear', 'refresh'], keyPrefix: 'brand:'),
            $this->cat('menu', 'Menu Cache', 'Store', 'Cached navigation menus.', 'registry', ['view', 'clear', 'refresh'], keyPrefix: 'menu:'),
            $this->cat('settings', 'Settings Cache', 'Store', 'Cached application settings.', 'settings', ['clear', 'refresh']),
            $this->cat('seo', 'SEO Cache', 'Store', 'Generated meta, structured data and sitemap.', 'registry', ['clear', 'refresh'], keyPrefix: 'seo:'),
            $this->cat('api', 'API Cache', 'Store', 'Cached API responses.', 'registry', ['clear', 'refresh'], keyPrefix: 'api:'),
            $this->cat('search', 'Search Cache', 'Store', 'Cached search results.', 'registry', ['clear', 'refresh'], keyPrefix: 'search:'),
            $this->cat('permission', 'Permission Cache', 'System', 'Role permissions and policies.', 'registry', ['clear', 'refresh'], keyPrefix: 'role.perms:'),
            $this->cat('widget', 'Widget Cache', 'Store', 'Homepage widgets: featured, popular, stats.', 'registry', ['view', 'clear', 'refresh'], keyPrefix: 'widget:'),
            $this->cat('statistics', 'Statistics Cache', 'Store', 'Dashboard reports and analytics.', 'registry', ['clear', 'refresh'], keyPrefix: 'stats:'),
            $this->cat('pwa', 'PWA Cache', 'Store', 'Manifest, offline pages and service worker config.', 'registry', ['clear', 'refresh'], keyPrefix: 'pwa:'),
        ];
    }

    protected function cat(string $id, string $label, string $group, string $description, string $provider, array $actions, array $clear = [], array $rebuild = [], ?string $keyPrefix = null, array $paths = [], ?string $pattern = null): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'group' => $group,
            'description' => $description,
            'provider' => $provider,
            'actions' => $actions,
            'clear_commands' => $clear,
            'rebuild_commands' => $rebuild,
            'key_prefix' => $keyPrefix,
            'paths' => $paths,
            'pattern' => $pattern,
        ];
    }

    public function category(string $id): ?array
    {
        foreach ($this->categories() as $category) {
            if ($category['id'] === $id) {
                return $category;
            }
        }
        return null;
    }

    public function groups(): array
    {
        $groups = [];
        foreach ($this->categories() as $category) {
            $groups[$category['group']][] = $category['id'];
        }
        return $groups;
    }

    // ------------------------------------------------------------------
    // Registry-backed caching
    // ------------------------------------------------------------------

    public function remember(string $category, string $key, int $ttl, callable $callback): mixed
    {
        return Cache::remember($key, $ttl, function () use ($category, $key, $ttl, $callback) {
            $value = $callback();
            $this->registerEntry($category, $key, $value, $ttl);
            CacheMetricsRecorder::trackKey($key);
            return $value;
        });
    }

    public function registerEntry(string $category, string $key, mixed $value, ?int $ttl = null): CacheEntry
    {
        $size = null;
        try {
            $size = mb_strlen(serialize($value));
        } catch (\Throwable $e) {
            // non-serializable value — skip size
        }

        return CacheEntry::updateOrCreate(
            ['key' => $key],
            [
                'category' => $category,
                'value_type' => is_object($value) ? get_class($value) : gettype($value),
                'size_bytes' => $size,
                'expires_at' => $ttl !== null ? now()->addSeconds($ttl) : null,
            ]
        );
    }

    // ------------------------------------------------------------------
    // Clear / refresh
    // ------------------------------------------------------------------

    public function clear(string $category, array $options = []): array
    {
        $cat = $this->category($category);
        if (!$cat) {
            throw new \InvalidArgumentException("Unknown cache category [{$category}].");
        }

        $start = microtime(true);
        $backup = $options['backup'] ?? false;
        if ($backup || CacheSetting::getValue('backup_before_clear', '0') === '1') {
            $this->backup();
        }

        $result = match ($cat['provider']) {
            'flush' => $this->clearFlush(),
            'artisan' => $this->runArtisan($cat['clear_commands']),
            'registry' => $this->clearRegistry($category),
            'settings' => $this->clearSettings(),
            'files' => $this->clearFiles($cat['paths'], $cat['pattern']),
            'session' => $this->clearSessions($options['session_action'] ?? 'expired', $options['session_user_id'] ?? null),
            'queue' => $this->clearQueue($options['queue_action'] ?? 'clear'),
            'package' => $this->clearPackage(),
            default => $this->clearFlush(),
        };

        $result['duration_ms'] = round((microtime(true) - $start) * 1000, 1);
        $result['status'] = 'success';

        $this->log('clear', $category, $result, $options['quiet'] ?? false);

        return $result;
    }

    public function clearAll(array $options = []): array
    {
        $start = microtime(true);
        $result = $this->clearFlush();
        $this->setProgress('Clearing caches', 10);

        $steps = ['config', 'route', 'view', 'event', 'translation', 'package'];
        $step = 10;
        foreach ($steps as $i => $id) {
            $this->runArtisan($this->category($id)['clear_commands']);
            $step = 10 + (($i + 1) / count($steps)) * 45;
            $this->setProgress("Clearing {$id}", $step);
        }

        $registryCats = collect($this->categories())->filter(fn ($c) => in_array($c['provider'], ['registry', 'settings', 'files'], true))->values();
        foreach ($registryCats as $i => $cat) {
            $this->clearRegistry($cat['id']);
            $step = 55 + (($i + 1) / max(1, count($registryCats))) * 40;
            $this->setProgress("Clearing {$cat['label']}", $step);
        }

        $result['duration_ms'] = round((microtime(true) - $start) * 1000, 1);
        $result['status'] = 'success';
        CacheSetting::setValue('last_clear_at', now()->toDateTimeString());
        $this->clearProgress();

        $this->log('clear_all', null, $result);

        return $result;
    }

    public function refresh(string $category, array $options = []): array
    {
        $clear = $this->clear($category, $options);
        $this->warm($category);

        return array_merge($clear, ['status' => 'success', 'refreshed' => true]);
    }

    protected function clearFlush(): array
    {
        Cache::flush();
        $removed = CacheEntry::count();
        CacheEntry::query()->delete();
        CacheSetting::setValue('last_clear_at', now()->toDateTimeString());
        return ['files_removed' => $removed, 'size_removed' => 0];
    }

    protected function runArtisan(array $commands): array
    {
        foreach ($commands as $command) {
            try {
                Artisan::call($command);
            } catch (\Throwable $e) {
                // some caches may not be built yet — that's acceptable
            }
        }
        return ['files_removed' => 0, 'size_removed' => 0];
    }

    protected function clearRegistry(string $category): array
    {
        $entries = CacheEntry::where('category', $category)->get();
        $filesRemoved = 0;
        $size = 0;
        foreach ($entries as $entry) {
            if (Cache::forget($entry->key)) {
                $filesRemoved++;
            }
            $size += $entry->size_bytes ?? 0;
        }
        CacheEntry::where('category', $category)->delete();

        $prefix = $this->category($category)['key_prefix'] ?? null;
        if ($prefix) {
            $this->deleteByPrefix($prefix);
        }

        return ['files_removed' => $filesRemoved, 'size_removed' => $size];
    }

    protected function deleteByPrefix(string $prefix): void
    {
        if (config('cache.default') !== 'database') {
            return;
        }
        try {
            $storePrefix = (string) config('cache.prefix');
            DB::table(config('cache.stores.database.table', 'cache'))
                ->where('key', 'like', $storePrefix . $prefix . '%')
                ->delete();
        } catch (\Throwable $e) {
            // ignore — table may not exist during early boot
        }
    }

    protected function clearSettings(): array
    {
        $prefixes = [
            \App\Models\Setting::class => 'setting',
            \App\Models\StoreSetting::class => 'store_setting',
            \App\Models\AppearanceSetting::class => 'appearance',
            \App\Models\PwaSetting::class => 'pwa_setting',
            \App\Models\SeoSetting::class => 'seo_setting',
            \App\Models\PushSetting::class => 'push_setting',
            \App\Models\FaqSetting::class => 'faq_setting',
            \App\Models\AppointmentSetting::class => 'appt_setting',
        ];

        $filesRemoved = 0;
        foreach ($prefixes as $model => $prefix) {
            foreach ($model::all() as $row) {
                if (Cache::forget("{$prefix}.{$row->key}")) {
                    $filesRemoved++;
                }
            }
        }

        return ['files_removed' => $filesRemoved, 'size_removed' => 0];
    }

    protected function clearFiles(array $paths, ?string $pattern = null): array
    {
        $base = storage_path('app/public');
        $filesRemoved = 0;
        $size = 0;
        foreach ($paths as $path) {
            $dir = $base . '/' . ltrim($path, '/');
            if (!is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir) as $file) {
                if ($pattern && !preg_match($pattern, $file->getFilename())) {
                    continue;
                }
                $size += $file->getSize();
                File::delete($file->getPathname());
                $filesRemoved++;
            }
        }
        return ['files_removed' => $filesRemoved, 'size_removed' => $size];
    }

    protected function clearSessions(string $action, ?int $userId = null): array
    {
        $lifetime = config('session.lifetime', 120);
        $expiredBefore = now()->subMinutes($lifetime)->timestamp;

        $removed = match ($action) {
            'all' => DB::table('sessions')->delete(),
            'user' => $userId ? DB::table('sessions')->where('user_id', $userId)->delete() : 0,
            default => DB::table('sessions')->where('last_activity', '<', $expiredBefore)->delete(),
        };

        return ['files_removed' => $removed ?? 0, 'size_removed' => 0];
    }

    protected function clearQueue(string $action): array
    {
        match ($action) {
            'retry' => $this->runArtisan(['queue:retry all']),
            'restart' => $this->runArtisan(['queue:restart']),
            default => $this->runArtisan(['queue:clear']),
        };
        return ['files_removed' => 0, 'size_removed' => 0];
    }

    protected function clearPackage(): array
    {
        $removed = 0;
        foreach (['packages.php', 'services.php'] as $file) {
            $path = base_path('bootstrap/cache/' . $file);
            if (is_file($path)) {
                File::delete($path);
                $removed++;
            }
        }
        return ['files_removed' => $removed, 'size_removed' => 0];
    }

    // ------------------------------------------------------------------
    // Stats / explorer / health
    // ------------------------------------------------------------------

    public function stats(): array
    {
        CacheMetricsRecorder::flush();
        $metrics = $this->drivers->activeMetrics();
        $totals = CacheMetricsRecorder::totals();

        return [
            'driver' => $this->drivers->active(),
            'driver_status' => $this->drivers->isAvailable($this->drivers->active()) ? 'ok' : 'error',
            'total_size' => $metrics['size_bytes'] ?? CacheEntry::sum('size_bytes') ?? 0,
            'total_entries' => $metrics['entries'] ?? CacheEntry::count(),
            'registry_entries' => CacheEntry::count(),
            'hits' => $totals['hits'],
            'misses' => $totals['misses'],
            'hit_rate' => $totals['hit_rate'],
            'miss_rate' => $totals['miss_rate'],
            'expired_entries' => CacheEntry::where('expires_at', '<', now())->count(),
            'memory_bytes' => $metrics['memory_bytes'] ?? null,
            'last_clear_at' => CacheSetting::getValue('last_clear_at'),
            'last_cleanup_at' => CacheSetting::getValue('last_cleanup_at'),
            'last_warm_at' => CacheSetting::getValue('last_warm_at'),
        ];
    }

    public function exploreEntries(array $filters = [], int $perPage = 25): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = CacheEntry::query();

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (!empty($filters['q'])) {
            $query->where('key', 'like', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'expired') {
                $query->where('expires_at', '<', now());
            } elseif ($filters['status'] === 'active') {
                $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
            }
        }

        $sort = $filters['sort'] ?? 'recent';
        match ($sort) {
            'key' => $query->orderBy('key'),
            'size' => $query->orderByDesc('size_bytes'),
            'accessed' => $query->orderByDesc('accessed_count'),
            'expires' => $query->orderByDesc('expires_at'),
            default => $query->orderByDesc('updated_at'),
        };

        return $query->paginate($perPage);
    }

    public function viewCount(): array
    {
        $dir = storage_path('framework/views');
        $count = 0;
        $size = 0;
        if (is_dir($dir)) {
            foreach (File::allFiles($dir) as $file) {
                if ($file->getExtension() === 'php') {
                    $count++;
                    $size += $file->getSize();
                }
            }
        }
        return ['count' => $count, 'size' => $size];
    }

    public function sessionCounts(): array
    {
        $lifetime = config('session.lifetime', 120);
        $expiredBefore = now()->subMinutes($lifetime)->timestamp;
        return [
            'active' => DB::table('sessions')->where('last_activity', '>=', $expiredBefore)->count(),
            'expired' => DB::table('sessions')->where('last_activity', '<', $expiredBefore)->count(),
            'total' => DB::table('sessions')->count(),
        ];
    }

    public function queueCounts(): array
    {
        return [
            'pending' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'completed' => 0,
        ];
    }

    public function healthChecks(): array
    {
        $stats = $this->stats();
        $checks = [];

        $checks[] = [
            'key' => 'driver_connected',
            'label' => 'Cache Driver Connected',
            'status' => $stats['driver_status'] === 'ok' ? 'ok' : 'error',
            'detail' => ucfirst($stats['driver']),
        ];

        if ($stats['driver'] === 'redis') {
            $checks[] = [
                'key' => 'redis_connected',
                'label' => 'Redis Connected',
                'status' => $stats['driver_status'] === 'ok' ? 'ok' : 'error',
                'detail' => 'Redis active driver',
            ];
        }

        $thresholdMb = (float) CacheSetting::getValue('size_threshold_mb', 80);
        $sizeMb = ($stats['total_size'] ?? 0) / 1024 / 1024;
        $checks[] = [
            'key' => 'cache_size',
            'label' => 'Large Cache Size',
            'status' => $sizeMb > $thresholdMb ? 'warning' : 'ok',
            'detail' => number_format($sizeMb, 1) . ' MB / ' . (int) $thresholdMb . ' MB threshold',
        ];

        $expired = $stats['expired_entries'] ?? 0;
        $checks[] = [
            'key' => 'expired_entries',
            'label' => 'Expired Entries',
            'status' => $expired > 0 ? 'warning' : 'ok',
            'detail' => "{$expired} expired",
        ];

        $hitRate = $stats['hit_rate'] ?? 0;
        $checks[] = [
            'key' => 'hit_rate',
            'label' => 'Cache Hit Rate',
            'status' => $hitRate < 50 ? 'warning' : 'ok',
            'detail' => $hitRate . '%',
        ];

        $this->notifier->runChecks($stats);

        return $checks;
    }

    // ------------------------------------------------------------------
    // Snapshots / scheduling / smart rules
    // ------------------------------------------------------------------

    public function snapshot(): CacheSnapshot
    {
        $stats = $this->stats();
        $totals = CacheMetricsRecorder::totals();

        $snapshot = CacheSnapshot::create([
            'captured_at' => now(),
            'entries' => $stats['total_entries'],
            'size_bytes' => $stats['total_size'],
            'hits' => $totals['hits'],
            'misses' => $totals['misses'],
            'hit_rate' => $totals['hit_rate'],
            'memory_bytes' => $stats['memory_bytes'],
            'data' => [
                'driver' => $stats['driver'],
                'driver_status' => $stats['driver_status'],
                'registry_entries' => $stats['registry_entries'],
                'expired_entries' => $stats['expired_entries'],
            ],
        ]);

        $this->pruneSnapshots();

        return $snapshot;
    }

    protected function pruneSnapshots(): void
    {
        $boundaryId = CacheSnapshot::orderByDesc('captured_at')->skip(720)->take(1)->value('id');
        if ($boundaryId) {
            CacheSnapshot::where('id', '<', $boundaryId)->delete();
        }
    }

    public function runScheduledTick(): void
    {
        if (CacheSetting::getValue('enable_automatic_cleanup', '1') !== '1') {
            return;
        }

        $frequency = CacheSetting::getValue('cleanup_frequency', 'hourly');
        $custom = CacheSetting::getValue('cleanup_custom_cron', '');
        $last = CacheSetting::getValue('last_cleanup_at', '');

        if (!$this->frequencyDue($frequency, $custom, $last)) {
            return;
        }

        $actions = json_decode(CacheSetting::getValue('cleanup_actions', '["clear_expired"]'), true) ?: ['clear_expired'];

        foreach ($actions as $action) {
            $this->runCleanupAction($action);
        }

        CacheSetting::setValue('last_cleanup_at', now()->toDateTimeString());
        $this->snapshot();
        $this->healthChecks();
    }

    protected function runCleanupAction(string $action): void
    {
        match ($action) {
            'clear_expired' => $this->clearExpired(),
            'refresh_products' => $this->refresh('product', ['quiet' => true]),
            'refresh_categories' => $this->refresh('category', ['quiet' => true]),
            'refresh_homepage' => $this->refresh('widget', ['quiet' => true]),
            'refresh_reports' => $this->refresh('statistics', ['quiet' => true]),
            'refresh_settings' => $this->refresh('settings', ['quiet' => true]),
            'refresh_seo' => $this->refresh('seo', ['quiet' => true]),
            default => null,
        };
    }

    public function clearExpired(): int
    {
        $expired = CacheEntry::where('expires_at', '<', now())->get();
        $removed = 0;
        foreach ($expired as $entry) {
            Cache::forget($entry->key);
            if ($entry->delete()) {
                $removed++;
            }
        }
        return $removed;
    }

    protected function frequencyDue(string $frequency, string $custom, string $last): bool
    {
        if ($last === '') {
            return true;
        }

        $lastTime = strtotime($last);
        if (!$lastTime) {
            return true;
        }

        return match ($frequency) {
            'hourly' => $lastTime < strtotime('-1 hour'),
            'daily' => $lastTime < strtotime('-1 day'),
            'weekly' => $lastTime < strtotime('-1 week'),
            'monthly' => $lastTime < strtotime('-1 month'),
            'custom' => $this->cronDue($custom),
            default => false,
        };
    }

    protected function cronDue(string $expression): bool
    {
        if (!trim($expression)) {
            return false;
        }
        try {
            return CronExpression::factory($expression)->isDue();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function triggerEvent(string $event): void
    {
        $rules = CacheSmartRule::where('event', $event)->where('is_enabled', true)->get();

        foreach ($rules as $rule) {
            foreach ((array) $rule->cache_types as $type) {
                if ($this->category($type)) {
                    $this->clear($type, ['quiet' => true]);
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // Warming
    // ------------------------------------------------------------------

    public function warm(?string $category = null): array
    {
        if (CacheSetting::getValue('enable_warming', '1') !== '1') {
            return ['status' => 'skipped', 'message' => 'Cache warming is disabled.'];
        }

        $targets = $category
            ? [$category]
            : $this->enabledWarmTargets();

        $total = count($targets);
        $warming = app(CacheWarmingService::class);
        foreach ($targets as $i => $target) {
            if ($this->category($target)) {
                $this->setProgress("Warming {$target}", $total ? (($i + 1) / $total) * 100 : 100);
                $warming->warm($target);
            }
        }
        $this->clearProgress();

        CacheSetting::setValue('last_warm_at', now()->toDateTimeString());
        $this->log('warm', $category, ['status' => 'success', 'files_removed' => count($targets)]);

        return ['status' => 'success', 'targets' => $targets];
    }

    protected function enabledWarmTargets(): array
    {
        $map = [
            'warm_homepage' => 'widget',
            'warm_categories' => 'category',
            'warm_featured_products' => 'product',
            'warm_popular_products' => 'product',
            'warm_product_pages' => 'product',
            'warm_menus' => 'menu',
            'warm_settings' => 'settings',
            'warm_sitemap' => 'seo',
        ];

        $targets = [];
        foreach ($map as $setting => $category) {
            if (CacheSetting::getValue($setting, '1') === '1') {
                $targets[] = $category;
            }
        }
        return array_values(array_unique($targets));
    }

    // ------------------------------------------------------------------
    // Backup / restore
    // ------------------------------------------------------------------

    public function backup(): array
    {
        $result = $this->backup->backup();
        $this->log('backup', null, ['status' => 'success', 'files_removed' => $result['entries']]);
        return array_merge(['status' => 'success'], $result);
    }

    public function restore(string $file): array
    {
        $restored = $this->backup->restore($file);
        $this->log('restore', null, ['status' => 'success', 'files_removed' => $restored]);
        return ['status' => 'success', 'restored' => $restored];
    }

    public function backupList(): array
    {
        return $this->backup->list();
    }

    // ------------------------------------------------------------------
    // Operation progress (for live progress bars)
    // ------------------------------------------------------------------

    public function setProgress(string $label, float $pct): void
    {
        CacheSetting::setValue('op_progress', json_encode([
            'label' => $label,
            'pct' => round($pct, 1),
            'at' => now()->toDateTimeString(),
        ]));
    }

    public function getProgress(): ?array
    {
        $raw = CacheSetting::getValue('op_progress', '');
        if ($raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    public function clearProgress(): void
    {
        CacheSetting::setValue('op_progress', '');
    }

    // ------------------------------------------------------------------
    // Logging / permissions
    // ------------------------------------------------------------------

    public function log(string $action, ?string $category, array $data = [], bool $quiet = false): void
    {
        if ($quiet || CacheSetting::getValue('log_operations', '1') !== '1') {
            return;
        }
        CacheLog::record([
            'user_id' => auth()?->id(),
            'action' => $action,
            'cache_type' => $category,
            'status' => $data['status'] ?? 'success',
            'duration_ms' => $data['duration_ms'] ?? null,
            'files_removed' => $data['files_removed'] ?? null,
            'size_removed' => $data['size_removed'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    public function can(string $capability): bool
    {
        $route = match ($capability) {
            'view' => 'cache.dashboard',
            'clear' => 'cache.clear',
            'warm' => 'cache.warm',
            'manage' => 'cache.settings',
            'drivers' => 'cache.manage-drivers',
            'scheduled' => 'cache.schedule',
            'logs' => 'cache.logs',
            'export' => 'cache.export',
            'backup' => 'cache.backup',
            default => null,
        };

        if (!$route) {
            return false;
        }
        $user = auth()?->user();
        if (!$user) {
            return false;
        }
        return $user->isSuperAdmin() || $user->hasAccess($route);
    }
}
