<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Services\Cache\CacheDriverManager;
use Illuminate\Support\Str;
use Livewire\Component;

class CacheSettings extends Component
{
    use CacheActions;

    public int $defaultTtl = 300;
    public bool $enableWarming = true;
    public bool $enableAutomaticCleanup = true;
    public int $maxCacheSizeMb = 100;
    public bool $compressionEnabled = false;
    public string $cacheDriver = 'database';
    public string $cachePrefix = '';
    public bool $logOperations = true;
    public bool $emailAlerts = false;
    public string $emailAlertsTo = '';
    public bool $enableDebug = false;
    public bool $enableStatistics = true;
    public string $apiToken = '';
    public int $sizeThresholdMb = 80;
    public int $hitRateDropThreshold = 20;

    public function mount(): void
    {
        $s = $this->cache()->settings();
        $this->defaultTtl = (int) ($s['default_ttl'] ?? 300);
        $this->enableWarming = ($s['enable_warming'] ?? '1') === '1';
        $this->enableAutomaticCleanup = ($s['enable_automatic_cleanup'] ?? '1') === '1';
        $this->maxCacheSizeMb = (int) ($s['max_cache_size_mb'] ?? 100);
        $this->compressionEnabled = ($s['compression_enabled'] ?? '0') === '1';
        $this->cacheDriver = $s['cache_driver'] ?? app(CacheDriverManager::class)->active();
        $this->cachePrefix = $s['cache_prefix'] ?? '';
        $this->logOperations = ($s['log_operations'] ?? '1') === '1';
        $this->emailAlerts = ($s['email_alerts_enabled'] ?? '0') === '1';
        $this->emailAlertsTo = $s['email_alerts_to'] ?? '';
        $this->enableDebug = ($s['enable_debug'] ?? '0') === '1';
        $this->enableStatistics = ($s['enable_statistics'] ?? '1') === '1';
        $this->apiToken = $s['api_token'] ?? '';
        $this->sizeThresholdMb = (int) ($s['size_threshold_mb'] ?? 80);
        $this->hitRateDropThreshold = (int) ($s['hit_rate_drop_threshold'] ?? 20);
    }

    public function save(): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        $this->cache()->setMany([
            'default_ttl' => (string) $this->defaultTtl,
            'enable_warming' => $this->enableWarming ? '1' : '0',
            'enable_automatic_cleanup' => $this->enableAutomaticCleanup ? '1' : '0',
            'max_cache_size_mb' => (string) $this->maxCacheSizeMb,
            'compression_enabled' => $this->compressionEnabled ? '1' : '0',
            'cache_prefix' => $this->cachePrefix,
            'log_operations' => $this->logOperations ? '1' : '0',
            'email_alerts_enabled' => $this->emailAlerts ? '1' : '0',
            'email_alerts_to' => $this->emailAlertsTo,
            'enable_debug' => $this->enableDebug ? '1' : '0',
            'enable_statistics' => $this->enableStatistics ? '1' : '0',
            'api_token' => $this->apiToken,
            'size_threshold_mb' => (string) $this->sizeThresholdMb,
            'hit_rate_drop_threshold' => (string) $this->hitRateDropThreshold,
        ]);
        $this->toast('Cache settings saved.');
    }

    public function regenerateToken(): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        $this->apiToken = 'cache_' . Str::random(40);
        $this->toast('New API token generated. Save to apply.');
    }

    public function render()
    {
        $available = app(CacheDriverManager::class)->available();
        $active = app(CacheDriverManager::class)->active();
        return view('livewire.admin.cache.cache-settings', compact('available', 'active'));
    }
}
