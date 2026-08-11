<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsCredit extends Model
{
    protected $fillable = [
        'sms_provider_id', 'balance', 'currency', 'low_threshold',
        'last_response', 'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'float',
            'low_threshold' => 'float',
            'checked_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(SmsProvider::class, 'sms_provider_id');
    }
}