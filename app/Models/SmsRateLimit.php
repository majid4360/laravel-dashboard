<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsRateLimit extends Model
{
    protected $fillable = [
        'scope', 'key', 'window_start', 'count',
    ];

    protected function casts(): array
    {
        return [
            'window_start' => 'datetime',
            'count' => 'integer',
        ];
    }
}