<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SmsProvider extends Model
{
    protected $fillable = [
        'slug', 'name', 'driver', 'is_active', 'is_default',
        'sender', 'priority', 'config_fields', 'config',
        'timeout', 'max_per_minute', 'description',
        'failover_order', 'selection_rule', 'credentials', 'settings',
        'balance', 'currency', 'balance_checked_at',
        'connection_status', 'connection_message',
        'last_used_at', 'total_sent', 'total_failed',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'priority' => 'integer',
            'config_fields' => 'array',
            'config' => 'array',
            'timeout' => 'integer',
            'max_per_minute' => 'integer',
            'failover_order' => 'integer',
            'selection_rule' => 'string',
            'credentials' => 'array',
            'settings' => 'array',
            'balance' => 'decimal:2',
            'balance_checked_at' => 'datetime',
            'last_used_at' => 'datetime',
            'total_sent' => 'integer',
            'total_failed' => 'integer',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(SmsTemplate::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(SmsCampaign::class);
    }

    public function credit(): HasOne
    {
        return $this->hasOne(SmsCredit::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}