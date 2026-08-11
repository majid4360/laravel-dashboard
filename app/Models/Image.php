<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    protected $fillable = [
        'original_name',
        'filename',
        'path',
        'small_path',
        'medium_path',
        'large_path',
        'alt_text',
        'size',
        'mime_type',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return Storage::url($this->path);
    }

    public function smallUrl(): ?string
    {
        return $this->small_path ? Storage::url($this->small_path) : null;
    }

    public function mediumUrl(): ?string
    {
        return $this->medium_path ? Storage::url($this->medium_path) : null;
    }

    public function largeUrl(): ?string
    {
        return $this->large_path ? Storage::url($this->large_path) : null;
    }
}
