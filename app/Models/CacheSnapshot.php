<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CacheSnapshot extends Model
{
    protected $fillable = [
        'captured_at', 'entries', 'size_bytes', 'hits', 'misses',
        'hit_rate', 'memory_bytes', 'data',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'entries' => 'integer',
            'size_bytes' => 'integer',
            'hits' => 'integer',
            'misses' => 'integer',
            'memory_bytes' => 'integer',
            'data' => 'array',
        ];
    }
}
