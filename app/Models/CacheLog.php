<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CacheLog extends Model
{
    protected $fillable = [
        'user_id', 'action', 'cache_type', 'status', 'duration_ms',
        'files_removed', 'size_removed', 'metadata', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'duration_ms' => 'integer',
            'files_removed' => 'integer',
            'size_removed' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(array $data): self
    {
        return static::create(array_merge([
            'status' => 'success',
            'ip_address' => request()?->ip(),
        ], $data));
    }
}
