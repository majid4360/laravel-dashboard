<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use App\Models\Order;
use Livewire\Component;
use Livewire\WithPagination;

class StoreCustomerManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $viewingId = null;
    public string $notes = '';
    public string $status = 'active';

    protected $queryString = ['search'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function viewCustomer(int $id): void
    {
        $this->viewingId = $id;
        $customer = Customer::findOrFail($id);
        $this->notes = $customer->notes ?? '';
        $this->status = $customer->status ?? 'active';
    }

    public function closeCustomer(): void
    {
        $this->viewingId = null;
    }

    public function saveCustomer(): void
    {
        Customer::findOrFail($this->viewingId)->update(['notes' => $this->notes, 'status' => $this->status]);
        session()->flash('message', 'Customer updated.');
        $this->viewCustomer($this->viewingId);
    }

    public function render()
    {
        $customers = Customer::withCount(['orders as total_orders', 'orders as total_spent' => fn ($q) => $q->selectRaw('coalesce(sum(total),0)')])
            ->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(15);

        $viewing = $this->viewingId ? Customer::with('orders')->find($this->viewingId) : null;

        return view('livewire.admin.store-customer-manager', compact('customers', 'viewing'));
    }
}
