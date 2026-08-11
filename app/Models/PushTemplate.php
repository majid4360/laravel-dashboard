<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PushTemplate extends Model
{
    protected $fillable = [
        'name', 'title', 'message', 'image', 'icon', 'badge', 'url',
        'action_buttons', 'priority', 'ttl', 'variables', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'action_buttons' => 'array',
            'variables' => 'array',
            'is_active' => 'boolean',
            'ttl' => 'integer',
        ];
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(PushNotification::class, 'template_id');
    }
}
