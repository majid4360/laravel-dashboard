<?php

namespace App\SMS\Contracts;

use App\SMS\SmsResult;

interface SmsDriver
{
    /** Send a text SMS message. */
    public function send(string $to, string $message, array $options = []): SmsResult;

    /** Send a pattern-based SMS (verification codes etc). */
    public function sendPattern(string $patternId, string $to, array $variables): SmsResult;

    /** Get the provider account balance. */
    public function getBalance(): array;

    /** Verify the connection to the provider (e.g. test credentials); returns ['ok' => bool, 'message' => string, ...]. */
    public function verifyConnection(): array;

    /** Query the delivery status for a message id. */
    public function getDeliveryStatus(string $messageId): array;

    /** Schema for dynamic settings UI (driver config form). */
    public function getConfigFields(): array;

    /** List of features this driver supports (e.g. ['balance','pattern','delivery_report','unicode']). */
    public function getSupportedFeatures(): array;
}