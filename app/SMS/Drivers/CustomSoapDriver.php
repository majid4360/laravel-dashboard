<?php

namespace App\SMS\Drivers;

use App\SMS\SmsResult;

class CustomSoapDriver extends AbstractRestDriver
{
    public function send(string $to, string $message, array $options = []): SmsResult
    {
        try {
            $client = new \SoapClient($this->config['wsdl'] ?? null, [
                'trace' => true,
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_NONE,
            ]);
            $method = $this->config['send_method'] ?? 'SendSMS';
            $params = $this->buildParams($to, $message, $options);
            $result = $client->__soapCall($method, [$params]);
            $result = json_decode(json_encode($result), true);

            $success = ($result['result'] ?? $result['status'] ?? 'ok') !== 'error';

            return $success
                ? SmsResult::ok('sent', (string) ($result['message_id'] ?? $result['id'] ?? ''), null, null, null, $result)
                : SmsResult::fail((string) ($result['error'] ?? 'SOAP send failed'), $result);
        } catch (\Throwable $e) {
            return SmsResult::fail($e->getMessage());
        }
    }

    public function getBalance(): array
    {
        return ['balance' => null, 'currency' => null, 'message' => 'Balance not supported for custom SOAP driver.'];
    }

    public function verifyConnection(): array
    {
        return ['ok' => !empty($this->config['wsdl']), 'message' => 'Custom SOAP driver is configured. Send a test SMS to verify.'];
    }

    public function getDeliveryStatus(string $messageId): array
    {
        return ['status' => 'unknown', 'message' => 'Delivery reports not supported for custom SOAP driver.'];
    }

    public function buildSendPayload(string $to, string $message, array $options = []): array
    {
        return [];
    }

    private function buildParams(string $to, string $message, array $options): array
    {
        $target = $this->config['params'] ?? ['to' => 'to', 'text' => 'text', 'sender' => 'sender'];

        return array_merge([
            $target['to'] ?? 'to' => $to,
            $target['text'] ?? 'text' => $message,
            $target['sender'] ?? 'sender' => $this->config['sender'] ?? '',
        ], $this->config['extra_params'] ?? []);
    }

    public function parseResponse(array $raw, string $to, string $message): SmsResult
    {
        return SmsResult::fail('Not used for SOAP driver');
    }

    public function getConfigFields(): array
    {
        return [
            ['key' => 'wsdl', 'label' => 'WSDL URL', 'type' => 'text', 'required' => true],
            ['key' => 'send_method', 'label' => 'SOAP Send Method', 'type' => 'text', 'default' => 'SendSMS'],
            ['key' => 'params', 'label' => 'Parameter Mapping (JSON)', 'type' => 'textarea', 'help' => 'e.g. {"to": "mobile", "text": "message", "sender": "from"}'],
            ['key' => 'extra_params', 'label' => 'Extra Parameters (JSON)', 'type' => 'textarea'],
            ['key' => 'sender', 'label' => 'Default Sender', 'type' => 'text'],
        ];
    }

    public function getSupportedFeatures(): array
    {
        return [];
    }
}