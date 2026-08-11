<?php

namespace App\Livewire;

use App\Models\Order;
use Livewire\Component;

class OrderConfirmation extends Component
{
    public ?Order $order = null;

    public function mount(string $orderNumber): void
    {
        $order = Order::with('items', 'customer')->where('order_number', $orderNumber)->firstOrFail();

        if (!in_array($order->order_number, session()->get('my_orders', []), true)) {
            abort(404);
        }

        $this->order = $order;
    }

    public function render()
    {
        return view('livewire.order-confirmation');
    }
}
