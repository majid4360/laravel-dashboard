<?php

namespace App\Services\Push\Drivers;

use App\Models\PushSubscriber;
use App\Models\PushSetting;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;

class OneSignalDriver implements PushDriver
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 10]);
    }

    public function send(PushSubscriber $subscriber, array $payload): array
    {
        $appId = PushSetting::get('onesignal_app_id');
        $restKey = PushSetting::get('onesignal_rest_key');
        if (!$appId || !$restKey) {
            return ['ok' => false, 'error' => 'OneSignal credentials not configured.'];
        }

        try {
            $response = $this->client->post('https://onesignal.com/api/v1/notifications', [
                RequestOptions::HEADERS => [
                    'Authorization' => 'Basic ' . $restKey,
                    'Content-Type' => 'application/json',
                ],
                RequestOptions::JSON => [
                    'app_id' => $appId,
                    'include_player_ids' => [$subscriber->endpoint],
                    'headings' => ['en' => $payload['title'] ?? ''],
                    'contents' => ['en' => $payload['body'] ?? ''],
                    'big_picture' => $payload['image'] ?? null,
                    'chrome_icon' => $payload['icon'] ?? null,
                    'url' => $payload['url'] ?? '/',
                    'data' => $payload['data'] ?? [],
                ],
            ]);
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return ['ok' => true, 'status' => $status];
            }
            return ['ok' => false, 'status' => $status, 'error' => 'OneSignal returned ' . $status];
        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
