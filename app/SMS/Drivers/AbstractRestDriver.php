<?php

namespace App\SMS\Drivers;

use App\SMS\Contracts\SmsDriver;
use App\SMS\SmsResult;
use Illuminate\Support\Facades\Http;

abstract class AbstractRestDriver implements SmsDriver
{
    /** @var array<string, mixed> */
    protected array $config = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function setConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Send an HTTP request and return normalized response.
     *
     * @return array{http_status: int, body: array, headers: array, raw: mixed}
     */
    protected function sendHttp(string $method, string $url, array $headers = [], mixed $body = null): array
    {
        $http = Http::timeout((int) ($this->config['timeout'] ?? 30));
        if (($this->config['ssl_verify'] ?? true) === false) {
            $http = $http->withoutVerifying();
        }

        if (!empty($headers)) {
            $http = $http->withHeaders($headers);
        }

        if ($body !== null) {
            if (is_array($body)) {
                $contentType = strtolower($headers['Content-Type'] ?? $headers['content-type'] ?? '');
                $body = str_contains($contentType, 'json') ? json_encode($body) : http_build_query($body);
            }
            $request = $http->send($method, $url, ['body' => $body]);
        } else {
            $request = $http->send($method, $url);
        }

        return [
            'http_status' => $request->status(),
            'body' => $request->json() ?? [],
            'headers' => $request->headers(),
            'raw' => $request->body(),
        ];
    }

    /**
     * Build the outgoing request payload. Subclasses must implement.
     *
     * @return array{method: string, url: string, headers: array, body: mixed}
     */
    abstract public function buildSendPayload(string $to, string $message, array $options = []): array;

    /**
     * Parse a raw HTTP response into an SmsResult. Subclasses must implement.
     */
    abstract public function parseResponse(array $raw, string $to, string $message): SmsResult;

    /**
     * Default pattern send — most REST drivers do not support patterns; override to enable.
     */
    public function sendPattern(string $patternId, string $to, array $variables): SmsResult
    {
        return SmsResult::fail("Driver [" . class_basename($this) . "] does not support pattern SMS.");
    }

    /**
     * Normalize a phone number to international format (98...).
     */
    protected function normalizeMobile(string $to): string
    {
        return preg_replace('/^0/', '98', ltrim($to, '+'));
    }
}