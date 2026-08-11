<?php

namespace App\Livewire\Admin;

use App\Models\Payment;
use Livewire\Component;
use Livewire\WithPagination;

class Transactions extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterGateway = '';
    public ?int $viewingId = null;

    protected $queryString = ['search', 'filterStatus', 'filterGateway'];

    public function updatingSearch() { $this->resetPage(); }

    public function view(int $id): void { $this->viewingId = $id; }
    public function closeModal(): void { $this->viewingId = null; }

    public function render()
    {
        $query = Payment::with('order.customer')->latest();
        if ($this->search) {
            $query->where(function ($b) {
                $b->where('transaction_id', 'like', "%{$this->search}%")
                  ->orWhere('authority', 'like', "%{$this->search}%")
                  ->orWhere('gateway_reference', 'like', "%{$this->search}%")
                  ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$this->search}%")
                      ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")));
            });
        }
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterGateway) {
            $query->where('gateway', $this->filterGateway);
        }
        $transactions = $query->paginate(20);
        $viewing = $this->viewingId ? Payment::with('order.customer')->find($this->viewingId) : null;
        $gateways = Payment::distinct()->pluck('gateway');

        return view('livewire.admin.transactions', compact('transactions', 'viewing', 'gateways'));
    }
}
