<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSearchHistory extends Model
{
    protected $table = 'user_search_history';

    protected $fillable = ['user_id', 'query', 'hits', 'pinned', 'last_searched_at'];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'pinned' => 'boolean',
            'last_searched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
