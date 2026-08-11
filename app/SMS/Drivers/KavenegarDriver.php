<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class KavenegarDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.kavenegar.com/v1/' . $this->config['api_key'] . '/account/info.json');
        $body = $raw['body'] ?? [];
        $remaining = $body['entries']['remaincredit'] ?? null;

        return [
            'balance' => is_numeric($remaining) ? (float) $remaining : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('GET', 'https://api.kavenegar.com/v1/' . $this->config['api_key'] . '/account/info.json');
        $ok = (int) ($raw['http_status'] ?? 0) === 200;

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: ' . ($raw['body']['message'] ?? 'invalid API key'),
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('GET', 'https://api.kavenegar.com/v1/' . $this->config['api_key'] . '/sms/status.json?messageid=' . $messageId);
        $body = $raw['body'] ?? [];
        $status = $body['entries'][0]['statusText'] ?? 'unknown';

        return ['status' => $status, 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $sender = $this->config['sender'] ?? $this->config['from'] ?? '';

        return [
            'method' => 'POST',
            'url' => 'https://api.kavenegar.com/v1/' . $this->config['api_key'] . '/sms/send.json',
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query([
                'receptor' => $this->normalizeMobile($to),
                'message' => $message,
                'sender' => $sender,
                'type' => $this->config['type'] ?? 'sms',
            ]),
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        if ((int) ($raw['http_status'] ?? 0) !== 200 || ($body['return']['status'] ?? 200) !== 200) {
            return SmsResult::fail($body['return']['message'] ?? 'Kavenegar request failed', $raw);
        }

        $entry = $body['entries'][0] ?? [];

        return SmsResult::ok('sent', (string) ($entry['messageid'] ?? null), null, (float) ($entry['cost'] ?? null), 'IRR', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true],
            ['key' => 'sender', 'label' => 'Sender Line Number', 'type' => 'text', 'required' => true, 'placeholder' => '1000xxxxx'],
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