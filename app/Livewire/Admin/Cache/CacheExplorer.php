<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheEntry;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Livewire\WithPagination;

class CacheExplorer extends Component
{
    use CacheActions, WithPagination;

    public string $search = '';
    public string $category = '';
    public string $status = 'all';
    public string $sort = 'recent';
    public ?string $viewKey = null;

    protected $queryString = ['search', 'category', 'status', 'sort'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function view(string $key): void
    {
        $this->viewKey = $key;
    }

    public function close(): void
    {
        $this->viewKey = null;
    }

    public function delete(string $key): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        Cache::forget($key);
        CacheEntry::where('key', $key)->delete();
        $this->toast("Removed cache key: {$key}");
    }

    public function refreshEntry(string $key): void
    {
        CacheEntry::where('key', $key)->increment('accessed_count', 0);
        $this->toast("Entry updated: {$key}");
    }

    public function render()
    {
        $entries = $this->cache()->exploreEntries([
            'category' => $this->category,
            'q' => $this->search,
            'status' => $this->status,
            'sort' => $this->sort,
        ]);

        $categories = collect($this->cache()->categories())
            ->mapWithKeys(fn ($c) => [$c['id'] => $c['label']]);

        $viewed = null;
        if ($this->viewKey) {
            $viewed = CacheEntry::where('key', $this->viewKey)->first();
            if ($viewed) {
                $viewed->value_preview = $this->preview($viewed->key);
            }
        }

        return view('livewire.admin.cache.cache-explorer', compact('entries', 'categories', 'viewed'));
    }

    protected function preview(string $key): string
    {
        try {
            $value = Cache::get($key);
        } catch (\Throwable $e) {
            return '(unreadable)';
        }
        if (is_string($value)) {
            return mb_strlen($value) > 500 ? mb_substr($value, 0, 500) . '…' : $value;
        }
        $json = json_encode($value, JSON_UNESCAPED_SLASHES);
        return $json === false ? gettype($value) : (mb_strlen($json) > 500 ? mb_substr($json, 0, 500) . '…' : $json);
    }
}
