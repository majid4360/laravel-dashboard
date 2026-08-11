<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class IPPanelDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('POST', 'https://api2.ippanel.com/api/v1/credit', [
            'Authorization' => 'AccessKey ' . $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['data']['balance'] ?? null) ? (float) $body['data']['balance'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('POST', 'https://api2.ippanel.com/api/v1/credit', [
            'Authorization' => 'AccessKey ' . $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];
        $ok = (int) ($raw['http_status'] ?? 0) === 200;

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: ' . ($body['message'] ?? 'invalid API key'),
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('GET', 'https://api2.ippanel.com/api/v1/messages/' . $messageId . '/status', [
            'Authorization' => 'AccessKey ' . $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['data']['status'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $sender = $this->config['sender'] ?? $this->config['from'] ?? '';

        return [
            'method' => 'POST',
            'url' => 'https://api2.ippanel.com/api/v1/messages',
            'headers' => [
                'Authorization' => 'AccessKey ' . $this->config['api_key'] ?? '',
                'Content-Type' => 'application/json',
            ],
            'body' => [
                'from' => $sender,
                'to' => [$this->normalizeMobile($to)],
                'text' => $message,
            ],
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        if (!in_array((int) ($raw['http_status'] ?? 0), [200, 201], true)) {
            return SmsResult::fail($body['message'] ?? 'IPPanel request failed', $raw);
        }

        return SmsResult::ok('sent', (string) ($body['data']['message_id'] ?? ''), null, null, 'IRR', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true],
            ['key' => 'sender', 'label' => 'Sender Number', 'type' => 'text', 'required' => true, 'placeholder' => '3000xxxx'],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'delivery_report', 'unicode'];
    }

    private function normalizeMobile(string $to): string
    {
        return preg_replace('/^0/', '98', ltrim($to, '+'));
    }
}