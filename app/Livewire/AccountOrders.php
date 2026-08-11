<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Order;
use Livewire\Component;
use Livewire\WithPagination;

class AccountOrders extends Component
{
    use WithPagination;

    public string $lookupEmail = '';
    public string $lookupNumber = '';
    public ?string $lookupError = null;
    public bool $showLookup = false;

    public function mount(): void
    {
        $this->showLookup = count(session()->get('my_orders', [])) === 0;
    }

    public function lookup()
    {
        $this->lookupError = null;
        $this->validate([
            'lookupEmail' => 'required|email',
            'lookupNumber' => 'required|string',
        ]);

        $customer = Customer::where('email', $this->lookupEmail)->first();
        $order = $customer
            ? $customer->orders()->where('order_number', $this->lookupNumber)->first()
            : null;

        if (!$order) {
            $this->lookupError = 'No order found for that email and order number.';
            return;
        }

        session()->push('my_orders', $order->order_number);
        return redirect()->route('account.order', ['order' => $order->order_number]);
    }

    public function render()
    {
        $numbers = array_values(array_unique(session()->get('my_orders', [])));
        $orders = Order::with('customer')
            ->whereIn('order_number', $numbers ?: ['__none__'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('livewire.account-orders', compact('orders'));
    }
}
