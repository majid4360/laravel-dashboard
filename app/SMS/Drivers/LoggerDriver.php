<?php

namespace App\SMS\Drivers;

use App\SMS\Contracts\SmsDriver;
use App\SMS\SmsResult;
use Illuminate\Support\Facades\Log;

class LoggerDriver implements SmsDriver
{
    protected array $config = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function send(string $to, string $message, array $options = []): SmsResult
    {
        Log::channel($this->config['channel'] ?? 'default')->info('SMS sent via LoggerDriver', [
            'to' => $to,
            'message' => $message,
            'provider' => $this->config['provider_name'] ?? 'logger',
        ]);

        return SmsResult::ok('sent', 'logger-' . uniqid());
    }

    public function sendPattern(string $patternId, string $to, array $variables): SmsResult
    {
        return $this->send($to, '[pattern ' . $patternId . '] ' . json_encode($variables, JSON_UNESCAPED_UNICODE));
    }

    public function getBalance(): array
    {
        return ['balance' => 999999, 'currency' => 'IRR', 'message' => 'Logger driver always returns full credit.'];
    }

    public function verifyConnection(): array
    {
        return ['ok' => true, 'message' => 'Logger driver is always connected.'];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        return ['status' => 'delivered'];
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'channel', 'label' => 'Log Channel', 'type' => 'text', 'default' => 'default'],
            ['key' => 'provider_name', 'label' => 'Provider Name (for logs)', 'type' => 'text', 'default' => 'logger'],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'delivery_report', 'unicode'];
    }
}