<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoMeta extends Model
{
    protected $fillable = [
        'seoable_type', 'seoable_id', 'title', 'description', 'focus_keywords',
        'canonical_url', 'robots', 'breadcrumb_title', 'og_title', 'og_description',
        'og_image', 'twitter_title', 'twitter_description', 'twitter_image',
        'twitter_card', 'schema', 'schema_types', 'score',
    ];

    protected function casts(): array
    {
        return [
            'focus_keywords' => 'array',
            'robots' => 'array',
            'schema' => 'array',
            'schema_types' => 'array',
            'score' => 'integer',
        ];
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getRobotsAttribute($value): array
    {
        $decoded = $value ? (is_array($value) ? $value : json_decode($value, true)) : [];
        return $decoded ?: ['index' => true, 'follow' => true];
    }

    public function robotsDirective(): string
    {
        $robots = $this->robots ?: ['index' => true, 'follow' => true];
        $parts = [];
        $parts[] = !empty($robots['index']) ? 'index' : 'noindex';
        $parts[] = !empty($robots['follow']) ? 'follow' : 'nofollow';
        if (empty($robots['archive'])) $parts[] = 'noarchive';
        if (empty($robots['snippet'])) $parts[] = 'nosnippet';
        if (empty($robots['imageindex'])) $parts[] = 'noimageindex';
        if (empty($robots['translate'])) $parts[] = 'notranslate';
        return implode(', ', $parts);
    }
}
