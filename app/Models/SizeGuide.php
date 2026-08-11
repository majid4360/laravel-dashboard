<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SizeGuide extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'description', 'brand_id', 'gender', 'region', 'default_unit',
        'fit_type', 'stretch_level', 'model_information', 'fabric_notes',
        'shrinkage_notes', 'washing_notes', 'measurement_instructions',
        'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'size_guide_category');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function columns(): HasMany
    {
        return $this->hasMany(SizeGuideColumn::class)->orderBy('sort_order');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(SizeGuideRow::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(SizeGuideImage::class)->orderBy('sort_order');
    }
}
