<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CacheSmartRule extends Model
{
    protected $fillable = ['event', 'cache_types', 'is_enabled'];

    protected function casts(): array
    {
        return [
            'cache_types' => 'array',
            'is_enabled' => 'boolean',
        ];
    }
}
