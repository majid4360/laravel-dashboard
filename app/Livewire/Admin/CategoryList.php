<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Livewire\Component;
use Livewire\WithPagination;

class CategoryList extends Component
{
    use WithPagination;

    public string $search = '';
    public $confirmDelete = null;

    protected $queryString = ['search'];

    public function confirmDeleteCat(int $id): void
    {
        $this->confirmDelete = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmDelete = null;
    }

    public function delete(int $id): void
    {
        $cat = Category::findOrFail($id);
        $cat->delete();
        $this->confirmDelete = null;
        session()->flash('message', "Category '{$cat->name}' deleted.");
    }

    public function render()
    {
        $categories = Category::with('parent')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.category-list', compact('categories'));
    }
}
