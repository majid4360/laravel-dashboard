<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FaqGroup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'description', 'status', 'sort_order', 'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class)->orderBy('sort_order');
    }

    public function activeItems(): HasMany
    {
        return $this->hasMany(FaqItem::class)->where('status', 'active')->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->morphedByMany(Product::class, 'assignable', 'faq_assignments');
    }

    public function categories(): BelongsToMany
    {
        return $this->morphedByMany(Category::class, 'assignable', 'faq_assignments');
    }

    public function brands(): BelongsToMany
    {
        return $this->morphedByMany(Brand::class, 'assignable', 'faq_assignments');
    }

    public function services(): BelongsToMany
    {
        return $this->morphedByMany(AppointmentService::class, 'assignable', 'faq_assignments');
    }

    /**
     * A group with no assignments is treated as global (displayed everywhere).
     */
    public function isGlobal(): bool
    {
        return $this->products()->count() + $this->categories()->count() + $this->brands()->count() + $this->services()->count() === 0;
    }
}
