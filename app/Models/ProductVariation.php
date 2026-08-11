<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'regular_price',
        'sale_price',
        'sale_price_from',
        'sale_price_to',
        'stock_quantity',
        'stock_status',
        'main_image',
        'gallery_images',
        'attributes',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:4',
            'sale_price' => 'decimal:4',
            'sale_price_from' => 'datetime',
            'sale_price_to' => 'datetime',
            'stock_quantity' => 'decimal:2',
            'gallery_images' => 'array',
            'attributes' => 'array',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
