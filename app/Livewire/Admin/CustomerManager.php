<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerManager extends Component
{
    use WithPagination;

    public string $search = '';
    public $confirmDelete = null;

    protected $queryString = ['search'];

    public function confirmDeleteCustomer(int $id): void
    {
        $this->confirmDelete = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmDelete = null;
    }

    public function delete(int $id): void
    {
        Customer::findOrFail($id)->delete();
        $this->confirmDelete = null;
        session()->flash('message', 'Customer deleted.');
    }

    public function render()
    {
        $customers = Customer::withCount('appointments')
            ->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(15);

        return view('livewire.admin.customer-manager', compact('customers'));
    }
}
