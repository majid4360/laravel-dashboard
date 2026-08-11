<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoSitemapItem extends Model
{
    protected $fillable = [
        'sitemap_type', 'url', 'priority', 'change_frequency', 'last_modified', 'include',
    ];

    protected function casts(): array
    {
        return [
            'last_modified' => 'datetime',
            'include' => 'boolean',
        ];
    }
}
