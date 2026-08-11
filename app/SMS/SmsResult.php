<?php

namespace App\SMS;

class SmsResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $status,      // sent, delivered, failed, rejected, pending
        public readonly ?string $messageId = null,
        public readonly ?string $message = null,
        public readonly ?float $cost = null,
        public readonly ?string $currency = null,
        public readonly ?array $raw = null,
    ) {
    }

    public static function ok(string $status = 'sent', ?string $messageId = null, ?string $message = null, ?float $cost = null, ?string $currency = null, ?array $raw = null): self
    {
        return new self(true, $status, $messageId, $message, $cost, $currency, $raw);
    }

    public static function fail(string $message, ?array $raw = null): self
    {
        return new self(false, 'failed', null, $message, null, null, $raw);
    }
}