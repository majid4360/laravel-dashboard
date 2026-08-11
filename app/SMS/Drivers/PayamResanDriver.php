<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class PayamResanDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('POST', 'https://rest.payamresan.com/api/GetCredit', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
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
        $raw = $this->sendHttp('POST', 'https://rest.payamresan.com/api/GetCredit', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
        ]);
        $body = $raw['body'] ?? [];
        $ok = isset($body['credit']);

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: invalid credentials.',
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('POST', 'https://rest.payamresan.com/api/GetDeliveries', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
            'recId' => $messageId,
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['recStatus'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        return [
            'method' => 'POST',
            'url' => 'https://rest.payamresan.com/api/SendSMS',
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query([
                'username' => $this->config['username'] ?? '',
                'password' => $this->config['password'] ?? '',
                'to' => $this->normalizeMobile($to),
                'from' => $this->config['sender'] ?? '',
                'text' => $message,
                'isFlash' => !empty($this->config['flash']) ? 'true' : 'false',
            ]),
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        $result = $body['SendSMSResult'] ?? null;

        if (is_string($result) && ctype_digit($result)) {
            return SmsResult::ok('sent', $result, null, null, 'IRR', $raw);
        }

        return SmsResult::fail($result ?? 'PayamResan request failed', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true],
            ['key' => 'sender', 'label' => 'Sender Number', 'type' => 'text', 'required' => true],
            ['key' => 'flash', 'label' => 'Flash SMS', 'type' => 'boolean', 'default' => false],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'delivery_report'];
    }

    private function normalizeMobile(string $to): string
    {
        return preg_replace('/^0/', '98', ltrim($to, '+'));
    }
}