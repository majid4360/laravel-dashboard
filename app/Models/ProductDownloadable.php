<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDownloadable extends Model
{
    protected $fillable = [
        'product_id',
        'file_name',
        'file_url',
        'download_limit',
        'download_expiry',
    ];

    protected function casts(): array
    {
        return [
            'download_limit' => 'integer',
            'download_expiry' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
