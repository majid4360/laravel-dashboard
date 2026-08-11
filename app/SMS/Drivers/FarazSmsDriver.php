<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class FarazSmsDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('POST', 'https://ippanel.com/api/select', [], [
            'op' => 'credit',
            'user' => $this->config['username'] ?? '',
            'pass' => $this->config['password'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['credit'] ?? null) ? (float) $body['credit'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('POST', 'https://ippanel.com/api/select', [], [
            'op' => 'credit',
            'user' => $this->config['username'] ?? '',
            'pass' => $this->config['password'] ?? '',
        ]);
        $body = $raw['body'] ?? [];
        $ok = isset($body['credit']);

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: ' . ($body['error'] ?? 'invalid credentials'),
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('POST', 'https://ippanel.com/api/select', [], [
            'op' => 'deliveryNew',
            'user' => $this->config['username'] ?? '',
            'pass' => $this->config['password'] ?? '',
            'msgid' => $messageId,
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['status'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $sender = $this->config['sender'] ?? $this->config['from'] ?? '';

        return [
            'method' => 'POST',
            'url' => 'https://ippanel.com/api/select',
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query([
                'op' => 'send',
                'user' => $this->config['username'] ?? '',
                'pass' => $this->config['password'] ?? '',
                'fromNum' => $sender,
                'toNum' => $this->normalizeMobile($to),
                'messageContent' => $message,
            ]),
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        $result = $body['result'] ?? null;

        if (is_string($result) && str_contains($result, '0,') && $result !== '0') {
            return SmsResult::ok('sent', $result, null, null, 'IRR', $raw);
        }
        if (is_numeric($result)) {
            return SmsResult::ok('sent', (string) $result, null, null, 'IRR', $raw);
        }

        return SmsResult::fail((string) $result, $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true],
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