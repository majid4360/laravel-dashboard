<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\SeoMeta;
use Livewire\Component;
use Livewire\WithPagination;

class SeoBulkManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterScore = '';
    public array $selected = [];
    public bool $selectAll = false;
    public string $bulkAction = '';
    public string $bulkTitlePrefix = '';
    public string $bulkTitleSuffix = '';
    public string $bulkDescription = '';
    public string $bulkRobots = '';
    public bool $isProcessing = false;
    public int $processed = 0;

    public function toggleSelect(int $id): void
    {
        $this->selected[$id] = !($this->selected[$id] ?? false);
    }

    public function toggleSelectAll(): void
    {
        $ids = Product::pluck('id');
        if ($this->selectAll) {
            $this->selected = [];
            $this->selectAll = false;
        } else {
            $this->selected = $ids->mapWithKeys(fn ($id) => [$id => true])->toArray();
            $this->selectAll = true;
        }
    }

    public function applyBulk(): void
    {
        $ids = array_keys(array_filter($this->selected ?? []));
        if (!count($ids)) {
            session()->flash('message', 'No products selected.');
            return;
        }

        $this->isProcessing = true;
        $this->processed = 0;

        foreach ($ids as $id) {
            $product = Product::find($id);
            if (!$product) continue;

            $meta = SeoMeta::firstOrCreate(
                ['seoable_type' => Product::class, 'seoable_id' => $id],
                []
            );

            $updates = [];
            if ($this->bulkTitlePrefix || $this->bulkTitleSuffix) {
                $updates['title'] = $this->bulkTitlePrefix . ($meta->title ?: $product->name) . $this->bulkTitleSuffix;
            }
            if ($this->bulkDescription !== '') {
                $updates['description'] = $this->bulkDescription;
            }
            if ($this->bulkRobots !== '') {
                $robots = $meta->robots ?: [];
                $robots['index'] = $this->bulkRobots !== 'noindex';
                $updates['robots'] = $robots;
            }

            if (count($updates)) {
                $meta->update($updates);
            }
            $this->processed++;
        }

        $this->isProcessing = false;
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('message', "Bulk update applied to {$this->processed} products.");
    }

    public function render()
    {
        $products = Product::with('seoMeta')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->filterScore === 'missing', fn ($q) => $q->whereDoesntHave('seoMeta')->orWhereHas('seoMeta', fn ($sq) => $sq->whereNull('title')))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.seo-bulk-manager', ['products' => $products]);
    }
}
