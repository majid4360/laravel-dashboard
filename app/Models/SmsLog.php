<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    protected $fillable = [
        'provider_id', 'template_id', 'batch_id', 'campaign_id',
        'to', 'message', 'status', 'message_id', 'cost',
        'credits_deducted', 'error', 'provider_response', 'request_id',
        'type', 'sent_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'float',
            'credits_deducted' => 'float',
            'provider_response' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(SmsProvider::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SmsTemplate::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SmsBatch::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class);
    }

    public function scopeSuccessful($query)
    {
        return $query->where('status', 'sent')->orWhere('status', 'delivered');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}