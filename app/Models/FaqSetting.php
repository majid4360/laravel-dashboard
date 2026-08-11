<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FaqSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("faq_setting.{$key}", function () use ($key, $default) {
            return static::where('key', $key)->first()?->value ?? $default;
        });
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("faq_setting.{$key}");
    }

    public static function allSettings(): array
    {
        return static::pluck('value', 'key')->toArray();
    }
}
