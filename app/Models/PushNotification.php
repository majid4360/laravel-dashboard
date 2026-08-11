<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PushNotification extends Model
{
    protected $fillable = [
        'template_id', 'title', 'message', 'image', 'icon', 'badge', 'url',
        'action_buttons', 'priority', 'ttl', 'send_type', 'target', 'status',
        'scheduled_at', 'sent_at', 'stats',
    ];

    protected function casts(): array
    {
        return [
            'action_buttons' => 'array',
            'target' => 'array',
            'stats' => 'array',
            'ttl' => 'integer',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(PushTemplate::class, 'template_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(PushRecipient::class, 'notification_id');
    }

    public function deliveredRecipients(): HasMany
    {
        return $this->hasMany(PushRecipient::class, 'notification_id')->where('status', 'delivered');
    }

    public function clickedRecipients(): HasMany
    {
        return $this->hasMany(PushRecipient::class, 'notification_id')->where('status', 'clicked');
    }
}
