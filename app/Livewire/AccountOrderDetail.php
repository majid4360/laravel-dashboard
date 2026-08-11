<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\Checkout\Cart;
use App\Services\Orders\OrderService;
use Livewire\Component;

class AccountOrderDetail extends Component
{
    public ?Order $order = null;

    public function mount(string $orderNumber): void
    {
        $order = Order::with('items', 'customer', 'payments', 'timeline')
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if (!in_array($order->order_number, session()->get('my_orders', []), true)) {
            abort(404);
        }

        $this->order = $order;
    }

    public function canCancel(): bool
    {
        return in_array($this->order->status, ['pending', 'awaiting_payment', 'processing'], true);
    }

    public function cancel(OrderService $orders): void
    {
        if (!$this->canCancel()) {
            return;
        }
        $orders->transitionStatus($this->order, 'cancelled',
            description: 'Cancelled by customer from order history.');
        $this->order->refresh();
    }

    public function reorder(Cart $cart): mixed
    {
        foreach ($this->order->items as $item) {
            $key = $item->meta['variation_id'] ?? null ? 'v' . $item->meta['variation_id'] : (string) $item->product_id;
            $cart->add($key, (int) $item->quantity);
        }
        return redirect()->route('checkout');
    }

    public function render()
    {
        return view('livewire.account-order-detail');
    }
}
