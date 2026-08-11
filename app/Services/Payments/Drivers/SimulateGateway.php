<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Services\Payments\PaymentDriver;

/**
 * Stand-in for a real online gateway. Redirects to a public route that
 * immediately confirms the payment, so the full online flow is exercisable.
 */
class SimulateGateway implements PaymentDriver
{
    public function pay(Order $order): ?string
    {
        return route('checkout.simulate', ['order' => $order->order_number]);
    }

    public function gatewayName(): string
    {
        return 'simulate';
    }
}
