<?php

namespace App\Livewire\Admin;

use App\Models\InventoryLog;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $adjustProductId = null;
    public string $adjustQty = '0';
    public string $adjustReason = 'manual_adjustment';
    public string $adjustNotes = '';

    protected $queryString = ['search'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openAdjust(int $productId): void
    {
        $this->adjustProductId = $productId;
        $this->adjustQty = '0';
        $this->adjustNotes = '';
    }

    public function closeAdjust(): void
    {
        $this->adjustProductId = null;
    }

    public function adjustStock(): void
    {
        $product = Product::findOrFail($this->adjustProductId);
        $change = (float) $this->adjustQty;
        $before = (float) $product->stock_qty;

        if ($change == 0) {
            $this->closeAdjust();
            return;
        }

        DB::transaction(function () use ($product, $before, $change) {
            $after = max(0, $before + $change);
            $product->update(['stock_qty' => $after]);
            InventoryLog::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'change' => $change,
                'reason' => $this->adjustReason,
                'notes' => $this->adjustNotes ?: null,
            ]);
        });

        auth()->user()?->logActivity('inventory_adjusted', "Adjusted stock for {$product->name}");
        $this->closeAdjust();
        session()->flash('message', 'Stock adjusted.');
    }

    public function render()
    {
        $products = Product::with('brand')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhere('sku', 'like', '%' . $this->search . '%')
            ->orderBy('name')
            ->paginate(15);

        $recentLogs = InventoryLog::with('product', 'user')->latest()->take(15)->get();

        return view('livewire.admin.inventory-manager', compact('products', 'recentLogs'));
    }
}
