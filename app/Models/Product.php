<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use App\Models\Concerns\Seoable;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes, Seoable;

    protected $fillable = [
        'type',
        'sku',
        'name',
        'slug',
        'description',
        'short_description',
        'status',
        'visibility',
        'featured',
        'main_image',
        'gallery_images',
        'brand_id',
        'user_id',
        'stock_qty',
        'reserved_stock',
        'sold_count',
        'views',
        'manage_stock',
        'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'gallery_images' => 'array',
            'stock_qty' => 'decimal:2',
            'reserved_stock' => 'decimal:2',
            'sold_count' => 'integer',
            'manage_stock' => 'boolean',
            'low_stock_threshold' => 'decimal:2',
        ];
    }

    public function getAvailableStockAttribute(): float
    {
        return (float) $this->stock_qty - (float) $this->reserved_stock;
    }

    /**
     * On-hand stock from the authoritative source, matching ProductDetails:
     * variation stock for variants, else product_meta.stock_quantity when the
     * meta manages stock, else products.stock_qty when the product manages it.
     * Null = stock is not managed.
     */
    public function onHandQuantity(?ProductVariation $variation = null): ?float
    {
        if ($variation) {
            if ($variation->stock_quantity !== null) {
                return (float) $variation->stock_quantity;
            }
            return $this->onHandQuantity();
        }
        // product_meta.manage_stock is the product form's "Manage Stock" toggle and
        // the authority for whether sales respect quantity. products.manage_stock
        // is a legacy column; it must not block sales when the admin turned the
        // product toggle off.
        if ($this->meta?->manage_stock && $this->meta->stock_quantity !== null) {
            return (float) $this->meta->stock_quantity;
        }
        return null; // stock not managed -> availability decided by stock_status
    }

    public function availableQuantity(?ProductVariation $variation = null): ?float
    {
        $onHand = $this->onHandQuantity($variation);
        if ($onHand !== null) {
            return max(0, $onHand - (float) $this->reserved_stock);
        }
        // Not tracked: buyable unless explicitly marked out of stock.
        $status = $variation?->stock_status ?: $this->meta?->stock_status ?: 'instock';
        return $status === 'outofstock' ? 0.0 : null;
    }

    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class);
    }

    public function contentSections(): HasMany
    {
        return $this->hasMany(ProductInformationSection::class)->where('status', 'active')->orderBy('sort_order');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected static function booted(): void
    {
        static::creating(fn (Product $product) => $product->slug ??= Str::slug($product->name));
    }

    public function meta(): HasOne
    {
        return $this->hasOne(ProductMeta::class);
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function downloadables(): HasMany
    {
        return $this->hasMany(ProductDownloadable::class);
    }

    public function attributeTerms(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttributeTerm::class, 'product_attribute_map')
            ->withPivot(['product_attribute_id', 'is_visible_on_product_page', 'is_used_for_variations'])
            ->withTimestamps();
    }

    public function attributeMap(): HasMany
    {
        return $this->hasMany(ProductAttributeMap::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
