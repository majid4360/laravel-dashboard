<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheEntry;
use Livewire\Component;

class CacheCategories extends Component
{
    use CacheActions;

    public function clear(string $id): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $result = $this->cache()->clear($id);
        $this->toastResult('Cleared ' . ($this->cache()->category($id)['label'] ?? $id), $result);
    }

    public function refresh(string $id): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $result = $this->cache()->refresh($id);
        $this->toastResult('Refreshed ' . ($this->cache()->category($id)['label'] ?? $id), $result);
    }

    public function render()
    {
        $cache = $this->cache();
        $grouped = collect($cache->categories())->groupBy('group');

        $estimates = [];
        foreach ($cache->categories() as $cat) {
            if ($cat['provider'] === 'registry') {
                $estimates[$cat['id']] = [
                    'count' => CacheEntry::where('category', $cat['id'])->count(),
                    'size' => (int) CacheEntry::where('category', $cat['id'])->sum('size_bytes'),
                ];
            } else {
                $estimates[$cat['id']] = ['count' => null, 'size' => null];
            }
        }

        return view('livewire.admin.cache.cache-categories', compact('grouped', 'estimates'));
    }
}
