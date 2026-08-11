<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqItem extends Model
{
    protected $fillable = [
        'faq_group_id', 'question', 'answer', 'icon', 'is_open_default', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_open_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FaqGroup::class, 'faq_group_id');
    }
}
