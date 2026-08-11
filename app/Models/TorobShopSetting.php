<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TorobShopSetting extends Model
{
    protected $table = 'torob_shop_settings';

    protected $fillable = [
        'integration_enabled',
        'token_version',
        'page_size',
        'product_sort',
        'orders_sync_enabled',
        'webhook_token',
    ];

    protected function casts(): array
    {
        return [
            'integration_enabled' => 'boolean',
            'orders_sync_enabled' => 'boolean',
        ];
    }

    /** Single-settings row singleton, cached. */
    public static function current(): self
    {
        return Cache::remember('torob.shop_settings', 60, function () {
            return static::query()->first() ?? static::create([]);
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::current()->getAttribute($key) ?? $default;
    }

    /** Whether the Torob integration is switched on for this shop. */
    public static function isEnabled(): bool
    {
        return (bool) static::getValue('integration_enabled', false);
    }

    public static function flushCache(): void
    {
        Cache::forget('torob.shop_settings');
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
    }
}