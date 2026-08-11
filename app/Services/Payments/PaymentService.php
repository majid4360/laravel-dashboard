<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Payments\Drivers\ManualGateway;
use App\Services\Payments\Drivers\SimulateGateway;
use App\Services\Payments\Gateways\GatewayRegistry;

class PaymentService
{
    public function __construct(
        private OrderService $orders,
        private GatewayRegistry $gateways,
    ) {
    }

    /** Legacy driver for manual/offline methods (cod, bank_transfer). */
    private function driverFor(Order $order): PaymentDriver
    {
        return match ($order->payment_method) {
            'cod', 'bank_transfer', 'manual' => new ManualGateway(),
            default => new SimulateGateway(),
        };
    }

    /**
     * Create pending payment transaction and, for gateways, redirect to the bank.
     */
    public function initiate(Order $order): ?string
    {
        $method = PaymentMethod::where('slug', $order->payment_method)->first();

        if ($method && $method->isGateway()) {
            return $this->initiateGateway($order, $method);
        }

        // Offline / legacy manual method
        $driver = $this->driverFor($order);
        $this->pendingPayment($order, $driver->gatewayName());
        return $driver->pay($order);
    }

    private function initiateGateway(Order $order, PaymentMethod $method): ?string
    {
        $gateway = $method->gateway;
        if (!$gateway) {
            return null;
        }
        $payment = $this->pendingPayment($order, $gateway->slug);
        $driver = $this->gateways->driverForGateway($gateway);

        $settings = array_merge($gateway->api_keys ?? [], [
            'toman_to_rial' => $gateway->toman_to_rial,
            'test_mode'     => $gateway->test_mode,
            'callback_url'  => $gateway->callback_url,
        ]);

        $result = $driver->createPayment($order, $settings);

        $payment->update([
            'authority'         => $result['authority'] ?? null,
            'amount_sent_to_bank' => $result['amount_sent'] ?? null,
            'request'           => $result['raw'] ?? null,
            'error_code'        => $result['error'] ?? null,
        ]);

        return $result['url'] ?? null;
    }

    public function confirm(Order $order, array $response = [], ?string $transactionId = null, ?string $reference = null, string $gateway = 'manual'): Payment
    {
        $payment = $this->pendingPayment($order, $gateway);
        $payment->update([
            'transaction_id' => $transactionId ?: 'TXN-' . strtoupper(\Illuminate\Support\Str::random(10)),
            'reference_number' => $reference,
            'response' => $response ?: null,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $order->update([
            'payment_status' => 'paid',
            'status' => in_array($order->status, ['pending', 'awaiting_payment'], true) ? 'processing' : $order->status,
        ]);

        $this->orders->reduceStock($order);
        $this->orders->addTimeline($order, 'order.paid',
            "Payment received via {$payment->gateway} ({$payment->transaction_id}).");

        return $payment;
    }

    public function markPaid(Order $order, ?User $user = null): Payment
    {
        $payment = $this->confirm($order, gateway: 'manual');
        $this->orders->addTimeline($order, 'order.paid',
            'Marked as paid by admin.', 'admin', $user?->id);
        $user?->logActivity('order_payment', "{$order->order_number} marked paid");
        return $payment;
    }

    public function fail(Order $order, array $response = [], ?string $transactionId = null, string $gateway = 'simulate'): Payment
    {
        $payment = $this->pendingPayment($order, $gateway);
        $payment->update([
            'transaction_id' => $transactionId,
            'response' => $response ?: null,
            'status' => Payment::STATUS_FAILED,
        ]);

        $order->update(['payment_status' => Payment::STATUS_FAILED]);
        $this->orders->addTimeline($order, 'order.payment_failed',
            "Payment failed via {$gateway}.");

        return $payment;
    }

    public function markUnpaid(Order $order, ?User $user = null): void
    {
        $order->update(['payment_status' => Payment::STATUS_PENDING]);
        $this->orders->addTimeline($order, 'order.payment_reset',
            'Payment status reset to pending.', 'admin', $user?->id);
        $user?->logActivity('order_payment', "{$order->order_number} marked unpaid");
    }

    private function pendingPayment(Order $order, string $gateway): Payment
    {
        $existing = $order->payments()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_FAILED])
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        return $order->payments()->create([
            'customer_id' => $order->customer_id,
            'method' => $order->payment_method,
            'gateway' => $gateway,
            'amount' => $order->total,
            'currency' => $order->currency,
            'status' => Payment::STATUS_PENDING,
        ]);
    }
}
