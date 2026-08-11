<?php

namespace App\Services\Payments\Gateways;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Simulates an Iranian bank gateway for safe testing without real credentials.
 * The customer is redirected to a confirmation URL that immediately calls back.
 */
class SimulateBankGateway implements PaymentGatewayInterface
{
    public function name(): string { return 'simulate'; }

    public function createPayment(Order $order, array $settings): array
    {
        $authority = strtoupper(Str::random(12));

        return [
            'authority'   => $authority,
            'url'         => route('payment.simulate', [
                'authority'   => $authority,
                'order'       => $order->id,
                'amount'      => $order->total,
            ]),
            'amount_sent' => $order->total,
            'raw'         => ['authority' => $authority, 'simulated' => true],
            'error'       => null,
        ];
    }

    public function verifyCallback(array $callbackData): array
    {
        return [
            'authority' => $callbackData['authority'] ?? null,
            'resCode'   => 0,
            'message'   => 'Simulated success',
            'raw'       => $callbackData,
        ];
    }

    public function verifyTransaction(array $callback, array $settings): array
    {
        return [
            'status'  => 'success',
            'message' => 'Simulated verification successful',
            'raw'     => ['simulated' => true],
        ];
    }

    public function validateSettings(array $settings): bool { return true; }
}
