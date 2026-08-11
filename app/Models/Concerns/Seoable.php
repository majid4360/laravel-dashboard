<?php

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait Seoable
{
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    public function seo(): ?SeoMeta
    {
        return $this->seoMeta()->first() ?? $this->seoMeta()->create([]);
    }

    public function getSeoAttribute(): ?SeoMeta
    {
        return $this->seoMeta()->first();
    }
}
