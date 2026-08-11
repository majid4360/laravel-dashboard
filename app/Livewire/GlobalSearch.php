<?php

namespace App\Livewire;

use App\Models\UserSearchHistory;
use App\Services\GlobalSearch\GlobalSearch as GlobalSearchService;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';
    public ?string $category = null;
    public array $groups = [];
    public array $recent = [];

    protected $queryString = [
        'q' => ['except' => ''],
        'category' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->q = request()->query('q', '');
        $this->category = request()->query('category') ?: null;
        $this->run();
    }

    public function updatedQ(): void
    {
        $this->run();
    }

    /** Called from Enter / the search button — records the term in history. */
    public function search(): void
    {
        $this->recordRecent();
        $this->run();
    }

    public function setCategory(?string $category): void
    {
        $this->category = $category ?: null;
        $this->run();
    }

    public function run(): void
    {
        $service = app(GlobalSearchService::class);
        $parsed = $service->parseQuery($this->q);
        $this->q = $parsed['q'];
        $effective = $parsed['category'] ?? $this->category;

        if ($effective && !in_array($effective, array_keys($service->categories(auth()->user())), true)) {
            $effective = null;
        }

        $this->groups = $this->q !== '' ? $service->search($this->q, $effective, auth()->user()) : [];
        $this->recent = $this->recent();
    }

    public function recordRecent(): void
    {
        $q = trim($this->q);
        if ($q === '' || !auth()->check()) {
            return;
        }
        $row = UserSearchHistory::firstOrCreate(
            ['user_id' => auth()->id(), 'query' => $q],
            ['hits' => 1, 'last_searched_at' => now()]
        );
        if (!$row->wasRecentlyCreated) {
            $row->increment('hits');
        }
        $row->update(['last_searched_at' => now()]);
        $this->recent = $this->recent();
    }

    public function useRecent(int $id): void
    {
        $row = UserSearchHistory::where('id', $id)->where('user_id', auth()->id())->first();
        if ($row) {
            $this->q = $row->query;
            $this->run();
        }
    }

    public function togglePin(int $id): void
    {
        $row = UserSearchHistory::where('id', $id)->where('user_id', auth()->id())->first();
        if ($row) {
            $row->update(['pinned' => !$row->pinned]);
        }
        $this->recent = $this->recent();
    }

    public function clearHistory(): void
    {
        UserSearchHistory::where('user_id', auth()->id())->delete();
        $this->recent = [];
    }

    private function recent(): array
    {
        return UserSearchHistory::where('user_id', auth()->id())
            ->orderByDesc('pinned')->orderByDesc('last_searched_at')
            ->limit(10)->get()->toArray();
    }

    public function render()
    {
        $service = app(GlobalSearchService::class);
        $categories = $service->categories(auth()->user());
        $total = collect($this->groups)->sum(fn ($g) => count($g['items']));

        return view('livewire.global-search', compact('categories', 'total'));
    }
}
