<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class ParsGreenDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('POST', 'https://login.parsgreen.com/apiv2/credit',
            ['X-API-KEY' => $this->config['api_key'] ?? ''], []);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['data']['credit'] ?? null) ? (float) $body['data']['credit'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('POST', 'https://login.parsgreen.com/apiv2/credit',
            ['X-API-KEY' => $this->config['api_key'] ?? ''], []);
        $ok = (int) ($raw['http_status'] ?? 0) === 200;

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: invalid API key.',
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('POST', 'https://login.parsgreen.com/apiv2/Message/GetStatus',
            ['X-API-KEY' => $this->config['api_key'] ?? ''], ['MessageID' => $messageId]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['data']['status'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        return [
            'method' => 'POST',
            'url' => 'https://login.parsgreen.com/apiv2/Message/SendSMS',
            'headers' => ['X-API-KEY' => $this->config['api_key'] ?? '', 'Content-Type' => 'application/json'],
            'body' => [
                'Mobiles' => [$this->normalizeMobile($to)],
                'Sender' => $this->config['sender'] ?? '',
                'MessageBody' => $message,
            ],
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        if ((int) ($raw['http_status'] ?? 0) !== 200 || ($body['IsSuccessful'] ?? false) !== true) {
            return SmsResult::fail($body['Message'] ?? 'ParsGreen request failed', $raw);
        }

        return SmsResult::ok('sent', (string) ($body['data']['MessageID'] ?? ''), null, null, 'IRR', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true],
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