<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CacheNotification extends Model
{
    protected $fillable = ['type', 'message', 'metadata', 'read_at'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }
}
