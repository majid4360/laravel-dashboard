<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FloatBlock extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image',
        'icon',
        'link',
        'group',
        'show_on_desktop',
        'show_on_mobile',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'show_on_desktop' => 'boolean',
            'show_on_mobile' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
