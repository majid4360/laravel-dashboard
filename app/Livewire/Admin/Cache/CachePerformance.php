<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheEntry;
use App\Models\CacheSnapshot;
use App\Services\Cache\CacheDriverManager;
use Livewire\Component;

class CachePerformance extends Component
{
    use CacheActions;

    public function render()
    {
        $cache = $this->cache();
        $stats = $cache->stats();
        $drivers = app(CacheDriverManager::class);

        $largest = CacheEntry::orderByDesc('size_bytes')->take(10)->get(['key', 'category', 'size_bytes']);
        $mostAccessed = CacheEntry::orderByDesc('accessed_count')->take(10)->get(['key', 'category', 'accessed_count']);
        $leastUsed = CacheEntry::orderBy('accessed_count')->where('accessed_count', '>=', 0)->take(10)->get(['key', 'category', 'accessed_count']);

        $avgTtl = CacheEntry::where('expires_at', '>', now())
            ->selectRaw('coalesce(avg((julianday(expires_at) - julianday(created_at)) * 86400), 0) as avg')
            ->value('avg');

        $diskBytes = $this->dirSize(storage_path('framework/cache'));
        $snapshots = CacheSnapshot::orderBy('captured_at')->get();
        $hitRateSeries = $snapshots->map(fn ($s) => [strtotime($s->captured_at) * 1000, (float) $s->hit_rate])->values()->all();
        $entriesSeries = $snapshots->map(fn ($s) => [strtotime($s->captured_at) * 1000, (int) $s->entries])->values()->all();

        return view('livewire.admin.cache.cache-performance', compact(
            'stats', 'drivers', 'largest', 'mostAccessed', 'leastUsed',
            'avgTtl', 'diskBytes', 'hitRateSeries', 'entriesSeries',
        ));
    }

    protected function dirSize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $size += $file->getSize();
        }
        return $size;
    }
}
