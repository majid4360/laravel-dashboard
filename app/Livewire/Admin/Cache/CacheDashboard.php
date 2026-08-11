<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheEntry;
use App\Models\CacheNotification;
use App\Models\CacheSnapshot;
use Livewire\Component;

class CacheDashboard extends Component
{
    use CacheActions;

    public function clear(string $category): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $result = $this->cache()->clear($category);
        $this->toastResult('Cleared ' . ($this->cache()->category($category)['label'] ?? $category), $result);
    }

    public function clearAll(): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $result = $this->cache()->clearAll();
        $this->toastResult('Cleared all caches', $result);
    }

    public function refresh(string $category): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $result = $this->cache()->refresh($category);
        $this->toastResult('Refreshed ' . ($this->cache()->category($category)['label'] ?? $category), $result);
    }

    public function warm(): void
    {
        if ($this->failIfNotAllowed('warm')) {
            return;
        }
        $result = $this->cache()->warm();
        $this->toast('Cache warming completed: ' . implode(', ', $result['targets'] ?? []), 'success');
    }

    public function render()
    {
        $cache = $this->cache();
        $stats = $cache->stats();
        $checks = $cache->healthChecks();
        $progress = $cache->getProgress();
        $snapshots = CacheSnapshot::orderBy('captured_at')->get();
        $notifications = CacheNotification::whereNull('read_at')->latest()->take(6)->get();
        $categories = collect($cache->categories())->groupBy('group');

        $avgLifetime = (float) CacheEntry::where('expires_at', '>', now())
            ->selectRaw('coalesce(avg((julianday(expires_at) - julianday(created_at)) * 86400), 0) as avg')
            ->value('avg');

        $usageSeries = $snapshots->map(fn ($s) => [strtotime($s->captured_at) * 1000, (int) $s->size_bytes])->values()->all();
        $entriesSeries = $snapshots->map(fn ($s) => [strtotime($s->captured_at) * 1000, (int) $s->entries])->values()->all();
        $hitRateSeries = $snapshots->map(fn ($s) => [strtotime($s->captured_at) * 1000, (float) $s->hit_rate])->values()->all();

        return view('livewire.admin.cache.cache-dashboard', compact(
            'stats', 'checks', 'progress', 'snapshots', 'notifications', 'categories',
            'avgLifetime', 'usageSeries', 'entriesSeries', 'hitRateSeries',
        ));
    }
}
