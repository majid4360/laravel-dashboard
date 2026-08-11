<?php

namespace App\SMS;

use App\Models\SmsProvider;
use App\SMS\Contracts\SmsDriver;
use App\SMS\Drivers\AsanakDriver;
use App\SMS\Drivers\CustomRestDriver;
use App\SMS\Drivers\CustomSoapDriver;
use App\SMS\Drivers\FarazSmsDriver;
use App\SMS\Drivers\GhasedakDriver;
use App\SMS\Drivers\IPPanelDriver;
use App\SMS\Drivers\KavenegarDriver;
use App\SMS\Drivers\LoggerDriver;
use App\SMS\Drivers\MelipayamakDriver;
use App\SMS\Drivers\ParsGreenDriver;
use App\SMS\Drivers\PayamResanDriver;
use App\SMS\Drivers\SmsIrDriver;
use InvalidArgumentException;

class SmsManager
{
    /** @var array<string, class-string<SmsDriver>> */
    public const DRIVERS = [
        'smsir' => SmsIrDriver::class,
        'kavenegar' => KavenegarDriver::class,
        'melipayamak' => MelipayamakDriver::class,
        'farazsms' => FarazSmsDriver::class,
        'ghasedak' => GhasedakDriver::class,
        'ippanel' => IPPanelDriver::class,
        'asanak' => AsanakDriver::class,
        'payamresan' => PayamResanDriver::class,
        'parsgreen' => ParsGreenDriver::class,
        'custom_rest' => CustomRestDriver::class,
        'custom_soap' => CustomSoapDriver::class,
        'logger' => LoggerDriver::class,
    ];

    /** @var array<string, SmsDriver> */
    protected array $instances = [];

    public function driver(?SmsProvider $provider = null): SmsDriver
    {
        $provider = $provider ?? SmsProvider::where('is_active', true)->orderBy('is_default', 'desc')->orderBy('priority')->first();

        if (!$provider) {
            throw new InvalidArgumentException('No active SMS provider configured.');
        }

        return $this->resolve($provider);
    }

    public function resolve(SmsProvider $provider): SmsDriver
    {
        $key = $provider->getKey();

        if (isset($this->instances[$key])) {
            return $this->instances[$key];
        }

        $driverClass = self::DRIVERS[$provider->driver] ?? null;
        if (!$driverClass) {
            throw new InvalidArgumentException("Driver [{$provider->driver}] is not supported.");
        }

        $config = is_array($provider->config) ? $provider->config : [];
        $config['sender'] = $provider->sender ?? ($config['sender'] ?? null);
        $config['timeout'] = $provider->timeout ?? ($config['timeout'] ?? 30);

        $driver = new $driverClass($config);
        if (method_exists($driver, 'setConfig')) {
            $driver->setConfig($config);
        }

        return $this->instances[$key] = $driver;
    }

    public function getSupportedDrivers(): array
    {
        return self::DRIVERS;
    }
}