<?php

namespace App\Services\Push\Drivers;

use App\Models\PushSubscriber;

class SimulateDriver implements PushDriver
{
    public function send(PushSubscriber $subscriber, array $payload): array
    {
        return ['ok' => true, 'simulated' => true, 'status' => 201];
    }
}
