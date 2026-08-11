<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Slider extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'show_on_desktop',
        'show_on_mobile',
    ];

    protected function casts(): array
    {
        return [
            'show_on_desktop' => 'boolean',
            'show_on_mobile' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Slider $slider) => $slider->slug ??= Str::slug($slider->name));
    }

    public function slides(): HasMany
    {
        return $this->hasMany(Slide::class)->orderBy('sort_order');
    }

    public function activeSlides(): HasMany
    {
        return $this->hasMany(Slide::class)->where('status', 'active')->orderBy('sort_order');
    }
}
