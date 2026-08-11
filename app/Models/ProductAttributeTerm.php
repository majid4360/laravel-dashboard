<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class ProductAttributeTerm extends Model
{
    protected $fillable = [
        'product_attribute_id',
        'name',
        'slug',
        'color',
        'image',
        'label',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProductAttributeTerm $term) {
            if (!$term->slug) {
                $term->slug = Str::slug($term->name);
            }
        });
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'product_attribute_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_attribute_map')
            ->withPivot(['is_visible_on_product_page', 'is_used_for_variations'])
            ->withTimestamps();
    }
}
