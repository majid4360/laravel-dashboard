<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class PushSubscriber extends Model
{
    protected $fillable = [
        'user_id', 'endpoint', 'p256dh', 'auth_secret', 'device_name', 'browser', 'os',
        'device_type', 'country', 'language', 'subscribed_at', 'last_active_at',
        'status', 'token',
    ];

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PushSubscriber $subscriber) {
            if (!$subscriber->token) {
                $subscriber->token = Str::random(64);
            }
            if (!$subscriber->subscribed_at) {
                $subscriber->subscribed_at = now();
            }
            if (!$subscriber->last_active_at) {
                $subscriber->last_active_at = now();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferences(): HasOne
    {
        return $this->hasOne(PushPreference::class, 'subscriber_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(PushRecipient::class, 'subscriber_id');
    }
}
