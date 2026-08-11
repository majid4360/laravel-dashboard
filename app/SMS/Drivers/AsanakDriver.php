<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class AsanakDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.asanak.com/webservice/v1/credit', [
            'Authorization' => 'Basic ' . base64_encode(($this->config['username'] ?? '') . ':' . ($this->config['password'] ?? '')),
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['data']['credit'] ?? null) ? (float) $body['data']['credit'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.asanak.com/webservice/v1/credit', [
            'Authorization' => 'Basic ' . base64_encode(($this->config['username'] ?? '') . ':' . ($this->config['password'] ?? '')),
        ]);
        $ok = (int) ($raw['http_status'] ?? 0) === 200;

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: ' . ($raw['body']['error']['message'] ?? 'invalid credentials'),
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('GET', 'https://api.asanak.com/webservice/v1/sms/status/' . $messageId, [
            'Authorization' => 'Basic ' . base64_encode(($this->config['username'] ?? '') . ':' . ($this->config['password'] ?? '')),
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['data']['status'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $username = $this->config['username'] ?? '';
        $password = $this->config['password'] ?? '';

        return [
            'method' => 'POST',
            'url' => 'https://api.asanak.com/webservice/v1/sms/send',
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode($username . ':' . $password),
                'Content-Type' => 'application/json',
            ],
            'body' => [
                'source' => $this->config['sender'] ?? '',
                'destination' => [$this->normalizeMobile($to)],
                'message' => $message,
            ],
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        if (!in_array((int) ($raw['http_status'] ?? 0), [200, 201], true)) {
            return SmsResult::fail($body['error']['message'] ?? 'Asanak request failed', $raw);
        }

        return SmsResult::ok('sent', (string) ($body['data']['uid'] ?? ''), null, null, 'IRR', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true],
            ['key' => 'sender', 'label' => 'Sender Number', 'type' => 'text', 'required' => true],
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