<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProductAttribute extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'is_taxonomy',
    ];

    protected function casts(): array
    {
        return [
            'is_taxonomy' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (ProductAttribute $attr) => $attr->slug ??= Str::slug($attr->name));
    }

    public function terms(): HasMany
    {
        return $this->hasMany(ProductAttributeTerm::class);
    }
}
