<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAttributeMap extends Model
{
    protected $table = 'product_attribute_map';

    protected $fillable = [
        'product_id',
        'product_attribute_id',
        'product_attribute_term_id',
        'is_visible_on_product_page',
        'is_used_for_variations',
    ];

    protected function casts(): array
    {
        return [
            'is_visible_on_product_page' => 'boolean',
            'is_used_for_variations' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'product_attribute_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeTerm::class, 'product_attribute_term_id');
    }
}
