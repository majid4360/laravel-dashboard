<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushPreference extends Model
{
    protected $fillable = [
        'subscriber_id', 'user_id',
        'promotions', 'new_products', 'price_drops', 'order_updates',
        'blog_news', 'appointment_reminders', 'restock_notifications',
    ];

    public const KEYS = [
        'promotions' => 'Promotions',
        'new_products' => 'New Products',
        'price_drops' => 'Price Drops',
        'order_updates' => 'Order Updates',
        'blog_news' => 'Blog News',
        'appointment_reminders' => 'Appointment Reminders',
        'restock_notifications' => 'Restock Notifications',
    ];

    protected function casts(): array
    {
        return [
            'promotions' => 'boolean',
            'new_products' => 'boolean',
            'price_drops' => 'boolean',
            'order_updates' => 'boolean',
            'blog_news' => 'boolean',
            'appointment_reminders' => 'boolean',
            'restock_notifications' => 'boolean',
        ];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(PushSubscriber::class, 'subscriber_id');
    }
}
