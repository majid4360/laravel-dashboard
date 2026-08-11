<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    protected $fillable = [
        'name', 'slug', 'color', 'email_template', 'notification_enabled', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'email_template' => 'boolean',
            'notification_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
