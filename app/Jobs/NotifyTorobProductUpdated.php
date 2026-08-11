<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\TorobSyncLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

/**
 * Notifies Torob in real-time that a product changed.
 *
 * POST https://api.torob.com/update/webhook/v1/
 * Authorization: Bearer {torob_webhook_token}
 * {"items": [{"page_url": "...", "page_unique": "123_1"}]}
 */
class NotifyTorobProductUpdated implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public readonly Product $product)
    {
    }

    public function handle(): void
    {
        $token = (string) \App\Models\TorobShopSetting::getValue('webhook_token') ?: (string) config('torob.webhook_token');
        $endpoint = (string) config('torob.endpoints.webhook');

        if ($token === '' || $endpoint === '') {
            return; // not configured; skip silently
        }

        $payload = [
            'items' => [[
                'page_url' => rtrim((string) config('app.url'), '/').'/shop/'.$this->product->slug,
                'page_unique' => $this->product->id.'_1',
            ]],
        ];

        try {
            $response = Http::timeout(15)
                ->withToken($token)
                ->post($endpoint, $payload);

            $status = $response->successful() ? 'success' : 'failed';
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
        }

        TorobSyncLog::create([
            'direction' => 'out',
            'endpoint' => $endpoint,
            'status' => $status,
            'records' => 1,
            'error' => $error ?? ($response->status() >= 400 ? $response->body() : null),
            'meta' => ['product_id' => $this->product->id, 'page_unique' => $this->product->id.'_1'],
        ]);

        if (($status ?? 'failed') === 'failed') {
            $this->fail(new \RuntimeException('Torob webhook failed. '.($error ?? '')));
        }
    }
}