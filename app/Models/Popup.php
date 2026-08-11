<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Popup extends Model
{
    protected $fillable = [
        'name',
        'description',
        'button_text',
        'button_url',
        'image',
        'style',
        'status',
        'trigger_type',
        'trigger_delay',
        'scroll_direction',
        'scroll_percent',
        'session_time',
        'display_limit',
    ];

    protected function casts(): array
    {
        return [
            'trigger_delay' => 'integer',
            'scroll_percent' => 'integer',
            'session_time' => 'integer',
            'display_limit' => 'integer',
        ];
    }
}
