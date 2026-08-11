<?php

namespace App\Services\Payments;

use App\Models\Order;

interface PaymentDriver
{
    /**
     * @return string|null redirect URL for online payment, or null for offline/manual methods
     */
    public function pay(Order $order): ?string;

    public function gatewayName(): string;
}
