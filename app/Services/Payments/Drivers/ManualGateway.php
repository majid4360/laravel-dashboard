<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Services\Payments\PaymentDriver;

/**
 * Offline methods: COD, bank transfer, manual. Payment is recorded as pending
 * and confirmed later by an admin (mark paid / verify).
 */
class ManualGateway implements PaymentDriver
{
    public function pay(Order $order): ?string
    {
        return null;
    }

    public function gatewayName(): string
    {
        return 'manual';
    }
}
