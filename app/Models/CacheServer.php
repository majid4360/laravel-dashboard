<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CacheServer extends Model
{
    protected $fillable = [
        'name', 'hostname', 'driver', 'status', 'base_url', 'api_token', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function getIsCurrentAttribute(): bool
    {
        return $this->hostname === gethostname();
    }
}
