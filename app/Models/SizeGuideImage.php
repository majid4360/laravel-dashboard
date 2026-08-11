<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SizeGuideImage extends Model
{
    protected $fillable = [
        'size_guide_id', 'image', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class, 'size_guide_id');
    }
}
