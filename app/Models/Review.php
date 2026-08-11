<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    protected $fillable = [
        'product_id', 'customer_id', 'order_id', 'rating', 'title', 'content',
        'comment', 'images', 'recommendation', 'verified_purchase',
        'status', 'approved', 'reply', 'helpful_count', 'not_helpful_count', 'featured',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'images' => 'array',
            'approved' => 'boolean',
            'verified_purchase' => 'boolean',
            'featured' => 'boolean',
            'helpful_count' => 'integer',
            'not_helpful_count' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function criteriaRatings(): HasMany
    {
        return $this->hasMany(ReviewRating::class);
    }

    public function pros(): HasMany
    {
        return $this->hasMany(ReviewPro::class)->orderBy('sort_order');
    }

    public function cons(): HasMany
    {
        return $this->hasMany(ReviewCons::class)->orderBy('sort_order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ReviewMedia::class)->orderBy('sort_order');
    }

    public function approvedMedia(): HasMany
    {
        return $this->hasMany(ReviewMedia::class)->where('approved', true)->orderBy('sort_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ReviewVote::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ReviewReport::class);
    }

    public function openReports(): HasMany
    {
        return $this->hasMany(ReviewReport::class)->where('status', 'open');
    }
}
