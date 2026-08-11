<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use App\Models\Concerns\Seoable;

class Post extends Model
{
    use SoftDeletes, Seoable;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'status',
        'published_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Post $post) => $post->slug ??= Str::slug($post->title));
        static::creating(function (Post $post) {
            if ($post->status === 'published' && !$post->published_at) {
                $post->published_at = now();
            }
        });
    }

    public function meta(): HasMany
    {
        return $this->hasMany(PostMeta::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class)->orderByDesc('created_at');
    }

    public function approvedComments(): HasMany
    {
        return $this->hasMany(PostComment::class)->where('approved', true)->orderByDesc('created_at');
    }

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $meta = $this->meta->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
    }

    public function setMeta(string $key, mixed $value): PostMeta
    {
        return PostMeta::updateOrCreate(
            ['post_id' => $this->id, 'meta_key' => $key],
            ['meta_value' => $value],
        );
    }
}
