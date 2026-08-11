<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewMedia extends Model
{
    protected $fillable = ['review_id', 'file_path', 'media_type', 'sort_order', 'approved'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'approved' => 'boolean',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
