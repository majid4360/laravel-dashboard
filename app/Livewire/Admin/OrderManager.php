<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\OrderStatus;
use Livewire\Component;
use Livewire\WithPagination;

class OrderManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterPayment = '';
    public ?int $viewingId = null;
    public string $adminNote = '';
    public string $trackingNumber = '';
    public string $trackingCarrier = '';
    public string $trackingUrl = '';

    protected $queryString = ['search', 'filterStatus', 'filterPayment'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function viewOrder(int $id): void
    {
        $order = Order::with('customer', 'items')->findOrFail($id);
        $this->viewingId = $id;
        $this->adminNote = $order->admin_notes ?? '';
        $this->trackingNumber = $order->tracking_number ?? '';
        $this->trackingCarrier = $order->tracking_carrier ?? '';
        $this->trackingUrl = $order->tracking_url ?? '';
    }

    public function closeOrder(): void
    {
        $this->viewingId = null;
    }

    public function updateStatus(int $id, string $status): void
    {
        $order = Order::findOrFail($id);
        $order->update(['status' => $status]);
        auth()->user()?->logActivity('order_status', "{$order->order_number} -> {$status}");
        $this->viewOrder($id);
    }

    public function updatePayment(int $id, string $status): void
    {
        Order::findOrFail($id)->update(['payment_status' => $status]);
        $this->viewOrder($id);
    }

    public function saveOrderDetails(): void
    {
        $order = Order::findOrFail($this->viewingId);
        $order->update([
            'admin_notes' => $this->adminNote,
            'tracking_number' => $this->trackingNumber ?: null,
            'tracking_carrier' => $this->trackingCarrier ?: null,
            'tracking_url' => $this->trackingUrl ?: null,
        ]);
        session()->flash('message', 'Order updated.');
        $this->viewOrder($this->viewingId);
    }

    public function render()
    {
        $query = Order::with('customer')->latest();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('order_number', 'like', '%' . $this->search . '%')
                  ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%' . $this->search . '%')->orWhere('email', 'like', '%' . $this->search . '%')->orWhere('phone', 'like', '%' . $this->search . '%'));
            });
        }
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterPayment) {
            $query->where('payment_status', $this->filterPayment);
        }

        $orders = $query->paginate(15);
        $statuses = OrderStatus::orderBy('sort_order')->get();
        $viewing = $this->viewingId ? Order::with('customer', 'items')->find($this->viewingId) : null;

        return view('livewire.admin.order-manager', compact('orders', 'statuses', 'viewing'));
    }
}
