<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushRecipient extends Model
{
    protected $fillable = [
        'notification_id', 'subscriber_id', 'user_id', 'status',
        'delivered_at', 'opened_at', 'clicked_at', 'dismissed_at', 'error',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(PushNotification::class, 'notification_id');
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(PushSubscriber::class, 'subscriber_id');
    }
}
