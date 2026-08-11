<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use Livewire\Component;
use Livewire\WithPagination;

class BrandList extends Component
{
    use WithPagination;

    public string $search = '';
    public $confirmDelete = null;

    protected $queryString = ['search'];

    public function confirmDeleteBrand(int $id): void
    {
        $this->confirmDelete = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmDelete = null;
    }

    public function delete(int $id): void
    {
        $brand = Brand::findOrFail($id);
        $brand->delete();
        $this->confirmDelete = null;
        session()->flash('message', "Brand '{$brand->name}' deleted.");
    }

    public function render()
    {
        $brands = Brand::with('parent')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.brand-list', compact('brands'));
    }
}
