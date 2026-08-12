<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductInformationSection extends Model
{
    protected $fillable = [
        'product_id', 'type', 'title', 'icon', 'sort_order', 'status', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'settings' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductInformationItem::class, 'section_id')->orderBy('sort_order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductInformationMedia::class, 'section_id')->orderBy('sort_order');
    }
}
