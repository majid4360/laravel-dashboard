<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class SmsIrDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function sendPattern(string $patternId, string $to, array $variables): SmsResult
    {
        $raw = $this->sendHttp('POST', 'https://api.sms.ir/v1/send/verify', [
            'x-api-key' => $this->config['api_key'] ?? '',
        ], [
            'mobile' => $this->normalizeMobile($to),
            'templateId' => (int) $patternId,
            'parameters' => collect($variables)->map(fn ($value, $key) => [
                'name' => $key,
                'value' => (string) $value,
            ])->values()->all(),
        ]);

        return $this->parseResponse($raw, $to, '[pattern ' . $patternId . ']');
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.sms.ir/v1/credit', [
            'x-api-key' => $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => (float) ($body['data']['credit'] ?? 0),
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.sms.ir/v1/credit', [
            'x-api-key' => $this->config['api_key'] ?? '',
        ]);
        $ok = (int) ($raw['http_status'] ?? 0) === 200;

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: ' . ($raw['body']['message'] ?? 'invalid API key'),
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('GET', 'https://api.sms.ir/v1/send/' . $messageId, [
            'x-api-key' => $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'status' => $body['data']['statusText'] ?? 'unknown',
            'raw' => $raw,
        ];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        return [
            'method' => 'POST',
            'url' => 'https://api.sms.ir/v1/send/bulk',
            'headers' => ['x-api-key' => $this->config['api_key'] ?? ''],
            'body' => [
                'lineNumber' => $this->config['sender'] ?? '',
                'messageTexts' => [$message],
                'mobiles' => [$this->normalizeMobile($to)],
            ],
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        if ((int) ($raw['http_status'] ?? 0) === 200 && ($body['data']['packId'] ?? null) !== null) {
            return SmsResult::ok(
                'sent',
                (string) $body['data']['packId'],
                null,
                null,
                'IRR',
                $raw
            );
        }

        return SmsResult::fail($body['message'] ?? 'sms.ir request failed', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true, 'help' => 'Your sms.ir API key (x-api-key header).'],
            ['key' => 'sender', 'label' => 'Line Number (Sender)', 'type' => 'text', 'required' => true, 'placeholder' => '3000xxxx'],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'pattern', 'delivery_report', 'unicode'];
    }

    private function normalizeMobile(string $to): string
    {
        return preg_replace('/^0/', '98', ltrim($to, '+'));
    }
}