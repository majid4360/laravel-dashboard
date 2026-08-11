<?php

namespace App\Services\Push\Drivers;

use App\Models\PushSubscriber;

interface PushDriver
{
    public function send(PushSubscriber $subscriber, array $payload): array;
}
