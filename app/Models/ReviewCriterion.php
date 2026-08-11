<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewCriterion extends Model
{
    protected $table = 'review_criteria';

    protected $fillable = [
        'category_id', 'product_id', 'name', 'scale', 'type', 'sort_order', 'is_required', 'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ReviewRating::class, 'criteria_id');
    }
}
