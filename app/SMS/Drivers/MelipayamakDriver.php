<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class MelipayamakDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        $raw = $this->sendHttp('POST', 'https://rest.payamak-panel.com/api/SendSMS/GetCredit', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
        ]);
        $body = $raw['body'] ?? [];

        return [
            'balance' => is_numeric($body['GetCreditResult'] ?? null) ? (float) $body['GetCreditResult'] : null,
            'currency' => 'IRR',
            'raw' => $raw,
        ];
    }

    public function verifyConnection(): array
    {
        $raw = $this->sendHttp('POST', 'https://rest.payamak-panel.com/api/SendSMS/GetCredit', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
        ]);
        $body = $raw['body'] ?? [];
        $ok = isset($body['GetCreditResult']);

        return [
            'ok' => $ok,
            'message' => $ok ? 'Connected successfully.' : 'Connection failed: invalid credentials.',
            'raw' => $raw,
        ];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        $raw = $this->sendHttp('POST', 'https://rest.payamak-panel.com/api/SendSMS/GetDeliveries2', [], [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
            'recId' => $messageId,
        ]);
        $body = $raw['body'] ?? [];

        return ['status' => $body['recId'] ?? 'unknown', 'raw' => $raw];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $sender = $this->config['sender'] ?? $this->config['from'] ?? '';
        $isFlash = !empty($this->config['flash']);

        $body = [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
            'to' => $this->normalizeMobile($to),
            'from' => $sender,
            'text' => $message,
            'isFlash' => $isFlash,
        ];
        if ($this->config['send_after'] ?? null) {
            $body['sendDate'] = $this->config['send_after'];
        }

        return [
            'method' => 'POST',
            'url' => 'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query($body),
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $body = $raw['body'] ?? [];
        $result = $body['SendSMSResult'] ?? null;

        if (is_string($result) && !str_starts_with($result, '0')) {
            return SmsResult::ok('sent', $result, null, null, 'IRR', $raw);
        }

        return SmsResult::fail($result ?? 'Melipayamak request failed', $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true],
            ['key' => 'sender', 'label' => 'Sender Number', 'type' => 'text', 'required' => true, 'placeholder' => '1000xxxx'],
            ['key' => 'flash', 'label' => 'Flash SMS', 'type' => 'boolean', 'default' => false],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return ['balance', 'delivery_report'];
    }
}