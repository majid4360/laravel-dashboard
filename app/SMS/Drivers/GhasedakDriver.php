<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class GhasedakDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.ghasedak.me/v2/credit', [
            'apikey' => $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['items']['credit'] ?? null) ? (float) $body['items']['credit'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.ghasedak.me/v2/credit', [
            'apikey' => $this->config['api_key'] ?? '',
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
        $raw = $this->sendHttp('GET', 'https://api.ghasedak.me/v2/sms/status?msgid=' . $messageId, [
            'apikey' => $this->config['api_key'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['items']['status'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $sender = $this->config['sender'] ?? $this->config['from'] ?? '';

        return [
            'method' => 'POST',
            'url' => 'https://api.ghasedak.me/v2/sms/send/simple',
            'headers' => [
                'apikey' => $this->config['api_key'] ?? '',
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => http_build_query([
                'receptor' => $this->normalizeMobile($to),
                'message' => $message,
                'linenumber' => $sender,
            ]),
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        $items = $body['items'] ?? [];

        if ((int) ($raw['http_status'] ?? 0) !== 200) {
            return SmsResult::fail($body['message'] ?? 'Ghasedak request failed', $raw);
        }

        return SmsResult::ok('sent', (string) ($items[0]['msgid'] ?? ''), null, null, 'IRR', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true],
            ['key' => 'sender', 'label' => 'Line Number (Sender)', 'type' => 'text', 'required' => true],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'delivery_report', 'unicode'];
    }
}