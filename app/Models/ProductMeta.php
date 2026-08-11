<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductMeta extends Model
{
    protected $table = 'product_meta';
    protected $fillable = [
        'product_id',
        'regular_price',
        'sale_price',
        'sale_price_from',
        'sale_price_to',
        'manage_stock',
        'stock_status',
        'stock_quantity',
        'low_stock_amount',
        'sold_individually',
        'tax_status',
        'tax_class',
        'weight',
        'length',
        'width',
        'height',
        'purchase_note',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:4',
            'sale_price' => 'decimal:4',
            'sale_price_from' => 'datetime',
            'sale_price_to' => 'datetime',
            'manage_stock' => 'boolean',
            'stock_quantity' => 'decimal:2',
            'low_stock_amount' => 'decimal:2',
            'sold_individually' => 'boolean',
            'weight' => 'decimal:2',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
