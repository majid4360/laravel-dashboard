<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentGateway extends Model
{
    protected $fillable = [
        'name', 'slug', 'is_enabled', 'description', 'sort_order',
        'toman_to_rial', 'direct_redirect', 'test_mode',
        'api_keys', 'callback_url', 'min_amount', 'max_amount',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'toman_to_rial' => 'boolean',
            'direct_redirect' => 'boolean',
            'test_mode' => 'boolean',
            'api_keys' => 'array',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
        ];
    }

    public function methods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }
}
