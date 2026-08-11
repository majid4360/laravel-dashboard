<?php

namespace App\Services\Push\Drivers;

use App\Models\PushSubscriber;
use App\Models\PushSetting;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;

class FcmDriver implements PushDriver
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 10]);
    }

    public function send(PushSubscriber $subscriber, array $payload): array
    {
        $serverKey = PushSetting::get('fcm_server_key');
        if (!$serverKey) {
            return ['ok' => false, 'error' => 'FCM server key not configured.'];
        }

        try {
            $response = $this->client->post('https://fcm.googleapis.com/fcm/send', [
                RequestOptions::HEADERS => [
                    'Authorization' => 'key=' . $serverKey,
                    'Content-Type' => 'application/json',
                ],
                RequestOptions::JSON => [
                    'to' => $subscriber->endpoint,
                    'notification' => [
                        'title' => $payload['title'] ?? '',
                        'body' => $payload['body'] ?? '',
                        'image' => $payload['image'] ?? null,
                        'icon' => $payload['icon'] ?? null,
                    ],
                    'data' => array_merge($payload['data'] ?? [], [
                        'url' => $payload['url'] ?? '/',
                    ]),
                    'android' => ['priority' => 'high'],
                ],
            ]);
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return ['ok' => true, 'status' => $status];
            }
            return ['ok' => false, 'status' => $status, 'error' => 'FCM returned ' . $status];
        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
