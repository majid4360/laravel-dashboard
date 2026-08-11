<?php

namespace App\Livewire\Admin;

use App\Models\SeoMeta;
use App\Services\Seo\SeoService;
use Livewire\Component;

class SeoPanel extends Component
{
    public string $seoableType = '';
    public int $seoableId = 0;
    public ?int $seoMetaId = null;

    public string $title = '';
    public string $description = '';
    public array $focusKeywords = [];
    public string $newKeyword = '';
    public string $canonicalUrl = '';
    public array $robots = ['index' => true, 'follow' => true, 'archive' => false, 'snippet' => false, 'imageindex' => false, 'translate' => false];
    public string $breadcrumbTitle = '';
    public string $ogTitle = '';
    public string $ogDescription = '';
    public string $ogImage = '';
    public string $twitterTitle = '';
    public string $twitterDescription = '';
    public string $twitterImage = '';
    public string $twitterCard = 'summary_large_image';
    public array $schemaTypes = ['Organization', 'Website', 'WebPage'];
    public string $schemaJson = '';
    public bool $showSchemaCode = false;
    public array $builtSchemas = [];
    public array $keywords = [];
    public array $analysis = [];
    public int $score = 0;

    public const SCHEMA_TYPES = [
        'Organization', 'Website', 'WebPage', 'Product', 'Article', 'BlogPosting',
        'NewsArticle', 'FAQPage', 'BreadcrumbList', 'LocalBusiness', 'Service',
        'Person', 'Event', 'Video', 'Recipe', 'Course', 'Review', 'AggregateRating', 'Offer', 'JobPosting',
    ];

    public function mount(string $seoableType, int $seoableId): void
    {
        $this->seoableType = $seoableType;
        $this->seoableId = $seoableId;

        $meta = SeoMeta::where('seoable_type', $seoableType)->where('seoable_id', $seoableId)->first();
        if ($meta) {
            $this->seoMetaId = $meta->id;
            $this->title = $meta->title ?? '';
            $this->description = $meta->description ?? '';
            $this->focusKeywords = $meta->focus_keywords ?? [];
            $this->canonicalUrl = $meta->canonical_url ?? '';
            $this->robots = $meta->robots ?: $this->robots;
            $this->breadcrumbTitle = $meta->breadcrumb_title ?? '';
            $this->ogTitle = $meta->og_title ?? '';
            $this->ogDescription = $meta->og_description ?? '';
            $this->ogImage = $meta->og_image ?? '';
            $this->twitterTitle = $meta->twitter_title ?? '';
            $this->twitterDescription = $meta->twitter_description ?? '';
            $this->twitterImage = $meta->twitter_image ?? '';
            $this->twitterCard = $meta->twitter_card ?? 'summary_large_image';
            $this->schemaTypes = $meta->schema_types ?? ['Organization', 'Website', 'WebPage'];
            $this->schemaJson = $meta->schema ? json_encode($meta->schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '';
            $this->score = $meta->score ?? 0;
        }

        $this->refreshAnalysis();
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, ['title', 'description', 'focusKeywords', 'canonicalUrl', 'ogTitle', 'ogDescription', 'twitterTitle', 'twitterDescription'])) {
        $this->refreshAnalysis();
        $this->buildSchemas();
    }
    }

    public function refreshAnalysis(): void
    {
        $service = app(SeoService::class);
        $analysis = $service->calculateScore($this->title, $this->description, $this->focusKeywords);
        $this->score = $analysis['score'];
        $this->analysis = $analysis;

        $this->keywords = $service->analyzeKeywords($this->focusKeywords, $this->title . ' ' . $this->description);
    }

    public function addKeyword(): void
    {
        $kw = trim($this->newKeyword);
        if ($kw !== '' && !in_array($kw, $this->focusKeywords)) {
            $this->focusKeywords[] = $kw;
        }
        $this->newKeyword = '';
        $this->refreshAnalysis();
    }

    public function removeKeyword(int $index): void
    {
        unset($this->focusKeywords[$index]);
        $this->focusKeywords = array_values($this->focusKeywords);
        $this->refreshAnalysis();
    }

    public function toggleRobot(string $key): void
    {
        $this->robots[$key] = !($this->robots[$key] ?? false);
    }

    public function toggleSchema(string $type): void
    {
        if (in_array($type, $this->schemaTypes)) {
            $this->schemaTypes = array_values(array_filter($this->schemaTypes, fn ($t) => $t !== $type));
        } else {
            $this->schemaTypes[] = $type;
        }
        $this->buildSchemas();
    }

    public function toggleSchemaCode(): void
    {
        $this->buildSchemas();
        $this->showSchemaCode = !$this->showSchemaCode;
    }

    /**
     * Build real JSON-LD for each selected schema type using the content's data.
     */
    public function buildSchemas(): void
    {
        $service = app(SeoService::class);
        $schemas = [];
        $model = $this->seoableType::find($this->seoableId);

        $base = [
            'url' => $this->canonicalUrl ?: url()->current(),
            'title' => $this->title ?: ($model?->name ?? $model?->title ?? ''),
            'description' => $this->description,
        ];

        if ($model && $model instanceof \App\Models\Product) {
            $base['name'] = $model->name;
            $base['image'] = $model->main_image ? \Illuminate\Support\Facades\Storage::url($model->main_image) : null;
            $base['price'] = $model->meta?->sale_price ?? $model->meta?->regular_price ?? null;
            $base['sku'] = $model->sku;
            $base['brand'] = $model->brand?->name;
            $base['rating'] = $model->reviews()->where('status', 'approved')->avg('rating');
            $base['reviewCount'] = $model->reviews()->where('status', 'approved')->count();
            $base['inStock'] = ($model->meta?->stock_status ?? 'instock') !== 'outofstock';
        }

        foreach ($this->schemaTypes as $type) {
            $built = $service->buildSchema($type, $base);
            if ($built) {
                $schemas[] = $built;
            }
        }

        $this->builtSchemas = $schemas;
    }

    public function save(): void
    {
        $schema = null;
        if (trim($this->schemaJson) !== '') {
            $decoded = json_decode($this->schemaJson, true);
            $schema = $decoded !== null ? $decoded : null;
        }

        $meta = SeoMeta::updateOrCreate(
            ['seoable_type' => $this->seoableType, 'seoable_id' => $this->seoableId],
            [
                'title' => $this->title ?: null,
                'description' => $this->description ?: null,
                'focus_keywords' => array_values(array_filter($this->focusKeywords)),
                'canonical_url' => $this->canonicalUrl ?: null,
                'robots' => $this->robots,
                'breadcrumb_title' => $this->breadcrumbTitle ?: null,
                'og_title' => $this->ogTitle ?: null,
                'og_description' => $this->ogDescription ?: null,
                'og_image' => $this->ogImage ?: null,
                'twitter_title' => $this->twitterTitle ?: null,
                'twitter_description' => $this->twitterDescription ?: null,
                'twitter_image' => $this->twitterImage ?: null,
                'twitter_card' => $this->twitterCard,
                'schema_types' => $this->schemaTypes,
                'schema' => $schema,
                'score' => $this->score,
            ]
        );

        $this->seoMetaId = $meta->id;
        session()->flash('seoPanelMessage', 'SEO settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.seo-panel', [
            'schemaTypeOptions' => self::SCHEMA_TYPES,
        ]);
    }
}
