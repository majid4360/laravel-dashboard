<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewRating extends Model
{
    protected $fillable = ['review_id', 'criteria_id', 'rating'];

    protected function casts(): array
    {
        return [
            'rating' => 'float',
        ];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function criteria(): BelongsTo
    {
        return $this->belongsTo(ReviewCriterion::class, 'criteria_id');
    }
}
