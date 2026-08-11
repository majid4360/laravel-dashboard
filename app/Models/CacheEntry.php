<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CacheEntry extends Model
{
    protected $fillable = [
        'key', 'category', 'value_type', 'size_bytes', 'expires_at', 'accessed_count', 'hits',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'size_bytes' => 'integer',
            'accessed_count' => 'integer',
            'hits' => 'integer',
        ];
    }

    public function getStatusAttribute(): string
    {
        if (!$this->expires_at) {
            return 'persistent';
        }
        return $this->expires_at->isFuture() ? 'active' : 'expired';
    }
}
