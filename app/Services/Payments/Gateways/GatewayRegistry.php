<?php

namespace App\Services\Payments\Gateways;

use App\Models\PaymentGateway;
use App\Models\PaymentMethod;

class GatewayRegistry
{
    /** Map gateway slug (payment_gateways.slug) → adapter class */
    private const ADAPTERS = [
        'mellat'    => MellatGateway::class,
        'saman'     => SimulateBankGateway::class,
        'parsian'   => SimulateBankGateway::class,
        'melli'     => SimulateBankGateway::class,
        'tejarat'   => SimulateBankGateway::class,
        'zarinpal'  => SimulateBankGateway::class,
        'simulate'  => SimulateBankGateway::class,
    ];

    public function driverForGateway(PaymentGateway $gateway): PaymentGatewayInterface
    {
        $class = self::ADAPTERS[$gateway->slug] ?? SimulateBankGateway::class;
        return new $class();
    }

    /** Resolve by slug — used in the callback handler. */
    public function resolve(string $slug): PaymentGatewayInterface
    {
        $gateway = PaymentGateway::where('slug', $slug)->where('is_enabled', true)->first();
        if (!$gateway) {
            throw new \RuntimeException("No enabled payment gateway for slug: {$slug}");
        }
        return $this->driverForGateway($gateway);
    }

    /** @return array<string, array{id: string, type: string, label: string}> */
    public static function list(): array
    {
        return [
            'mellat'   => ['id' => 'mellat',   'type' => 'mellat',   'label' => 'به‌پرداخت ملت'],
            'saman'    => ['id' => 'saman',     'type' => 'saman',    'label' => 'سامان'],
            'parsian'  => ['id' => 'parsian',   'type' => 'parsian',  'label' => 'پارسیان'],
            'melli'    => ['id' => 'melli',     'type' => 'melli',    'label' => 'ملی'],
            'tejarat'  => ['id' => 'tejarat',   'type' => 'tejarat',  'label' => 'تجارت'],
            'zarinpal' => ['id' => 'zarinpal',  'type' => 'zarinpal', 'label' => 'زرین‌پال'],
        ];
    }
}
