<?php

namespace App\Services\Payments\Gateways;

use App\Models\Order;

interface PaymentGatewayInterface
{
    /** Customer-facing name */
    public function name(): string;

    /**
     * Initialize a payment and return redirect information.
     *
     * @return array{url: string, authority: string|null, amount_sent: float, raw: array}
     */
    public function createPayment(Order $order, array $settings): array;

    /**
     * Normalize the raw callback data from the bank into our internal shape.
     *
     * @return array{authority: string, resCode: int|string, message: string, raw: array}
     */
    public function verifyCallback(array $callbackData): array;

    /**
     * Server-side verification (never trust the browser callback).
     *
     * @return array{status: string, message: string, raw: array}
     */
    public function verifyTransaction(array $callback, array $settings): array;

    /** Can this gateway process payments with the current configuration? */
    public function validateSettings(array $settings): bool;
}
