<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsSetting extends Model
{
    protected $fillable = [
        'default_provider_id',
        'app_name',
        'status',
        'log_enabled',
        'log_level',
        'sms_ir_token',
    ];

    protected function casts(): array
    {
        return [
            'log_enabled' => 'boolean',
        ];
    }

    public function defaultProvider(): BelongsTo
    {
        return $this->belongsTo(SmsProvider::class, 'default_provider_id');
    }
}