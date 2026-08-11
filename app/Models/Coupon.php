<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'description', 'discount_type', 'amount', 'min_purchase', 'max_purchase',
        'usage_limit', 'usage_per_customer', 'start_date', 'expiry_date',
        'restrictions', 'is_active', 'stackable', 'used_count',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'max_purchase' => 'decimal:2',
            'usage_limit' => 'integer',
            'usage_per_customer' => 'integer',
            'start_date' => 'date',
            'expiry_date' => 'date',
            'restrictions' => 'array',
            'is_active' => 'boolean',
            'stackable' => 'boolean',
        ];
    }

    public static function generateCode(int $length = 8, string $prefix = '', string $suffix = ''): string
    {
        do {
            $code = $prefix . Str::upper(Str::random($length)) . $suffix;
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
