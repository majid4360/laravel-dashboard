<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = [
        'name', 'countries', 'states', 'cities', 'postal_codes', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'countries' => 'array',
            'states' => 'array',
            'cities' => 'array',
            'postal_codes' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class);
    }
}
