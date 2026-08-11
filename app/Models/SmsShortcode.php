<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsShortcode extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'variables',
        'has_value', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'has_value' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}