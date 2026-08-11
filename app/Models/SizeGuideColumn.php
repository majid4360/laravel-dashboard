<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SizeGuideColumn extends Model
{
    protected $fillable = [
        'size_guide_id', 'name', 'unit', 'description', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class, 'size_guide_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(SizeGuideValue::class, 'column_id');
    }
}
