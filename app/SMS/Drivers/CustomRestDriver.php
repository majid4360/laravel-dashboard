<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class CustomRestDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        $payload = $this->buildSendPayload($to, $message, $options);
        $raw = $this->sendHttp($payload['method'], $payload['url'], $payload['headers'], $payload['body']);

        return $this->parseResponse($raw, $to, $message);
    }

    public function getBalance(): array
    {
        return ['balance' => null, 'currency' => null, 'message' => 'Balance not supported for custom driver.'];
    }

    public function verifyConnection(): array
    {
        return ['ok' => true, 'message' => 'Custom REST driver is configured. Send a test SMS to verify.'];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        return ['status' => 'unknown', 'message' => 'Delivery reports not supported for custom driver.'];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        $body = $this->replaceVars($this->config['request_body'] ?? [], $to, $message, $options);
        $headers = $this->replaceVars($this->config['headers'] ?? [], $to, $message, $options);

        return [
            'method' => strtoupper($this->config['method'] ?? 'POST'),
            'url' => $this->config['endpoint'] ?? '',
            'headers' => $headers,
            'body' => $body,
        ];
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        $mapping = $this->config['response_mapping'] ?? [];
        $body = $raw['body'] ?? [];
        $successPath = $mapping['success'] ?? 'success';
        $messageIdPath = $mapping['message_id'] ?? null;
        $errorPath = $mapping['error'] ?? 'error';

        $success = $this->getByPath($body, $successPath);
        if ($success === false || strtolower((string) $success) === 'false' || (is_numeric($success) && (int) $success === 0)) {
            return SmsResult::fail((string) ($this->getByPath($body, $errorPath) ?? 'Request failed'), $raw);
        }

        return SmsResult::ok('sent', $messageIdPath ? (string) $this->getByPath($body, $messageIdPath) : null, null, null, null, $raw);
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'endpoint', 'label' => 'Endpoint URL', 'type' => 'text', 'required' => true],
            ['key' => 'method', 'label' => 'HTTP Method', 'type' => 'select', 'options' => ['POST' => 'POST', 'GET' => 'GET', 'PUT' => 'PUT'], 'default' => 'POST'],
            ['key' => 'headers', 'label' => 'Headers (JSON key/value)', 'type' => 'textarea', 'help' => 'e.g. {"Authorization": "Bearer TOKEN"}. Supports {to}, {message}, {sender}.'],
            ['key' => 'request_body', 'label' => 'Request Body (JSON)', 'type' => 'textarea', 'help' => 'e.g. {"to": "{to}", "text": "{message}", "from": "{sender}"}'],
            ['key' => 'response_mapping', 'label' => 'Response Mapping (JSON)', 'type' => 'textarea', 'help' => 'e.g. {"success": "data.status", "message_id": "data.id", "error": "message"}'],
            ['key' => 'sender', 'label' => 'Default Sender', 'type' => 'text'],
            ['key' => 'timeout', 'label' => 'Timeout (seconds)', 'type' => 'number', 'default' => 30],
            ['key' => 'ssl_verify', 'label' => 'Verify SSL', 'type' => 'boolean', 'default' => true],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return [];
    }

    private function replaceVars(array $value, string $to, string $message, array $options): array
    {
        $result = [];
        foreach ($value as $k => $v) {
            if (is_array($v)) {
                $result[$k] = $this->replaceVars($v, $to, $message, $options);
            } else {
                $result[$k] = str_replace(
                    ['{to}', '{message}', '{sender}', '{pattern_id}'],
                    [$to, $message, $this->config['sender'] ?? '', $options['pattern_id'] ?? ''],
                    (string) $v
                );
            }
        }

        return $result;
    }

    private function getByPath(array $data, ?string $path): mixed
    {
        if (!$path) {
            return null;
        }
        $value = $data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}