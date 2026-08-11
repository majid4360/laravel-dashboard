<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    protected $fillable = [
        'gateway_id', 'name', 'slug', 'instructions', 'description',
        'is_enabled', 'additional_fee', 'supported_currencies', 'logo', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'additional_fee' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    /** True if this method has a backing gateway (online payment). */
    public function isGateway(): bool
    {
        return $this->gateway_id !== null;
    }
}
