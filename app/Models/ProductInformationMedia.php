<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductInformationMedia extends Model
{
    protected $fillable = [
        'section_id', 'type', 'title', 'description', 'file_path', 'url', 'thumbnail', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ProductInformationSection::class, 'section_id');
    }
}
