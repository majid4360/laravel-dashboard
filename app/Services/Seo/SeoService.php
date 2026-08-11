<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Models\SeoSetting;
use Illuminate\Support\Str;

class SeoService
{
    // --- Template rendering ---
    public function renderTemplate(string $template, array $variables = []): string
    {
        $defaults = [
            'site_name' => SeoSetting::get('website_name', config('app.name')),
            'separator' => SeoSetting::get('default_separator', '|'),
            'year' => date('Y'),
        ];
        $vars = array_merge($defaults, $variables);

        foreach ($vars as $key => $value) {
            if ($value !== null) {
                $template = str_replace('{' . $key . '}', (string) $value, $template);
            }
        }
        return $template;
    }

    public function defaultTitle(string $title, string $siteName = ''): string
    {
        $template = SeoSetting::get('default_title_template', '{title} {separator} {site_name}');
        return $this->renderTemplate($template, [
            'title' => $title,
            'site_name' => $siteName ?: SeoSetting::get('website_name', config('app.name')),
        ]);
    }

    // --- Title analysis ---
    public function analyzeTitle(?string $title, array $focusKeywords = []): array
    {
        $title = trim($title ?? '');
        $len = mb_strlen($title);
        $status = 'ok';
        $messages = [];

        if ($len === 0) {
            $status = 'danger';
            $messages[] = 'Title is missing.';
        } elseif ($len < 30) {
            $status = 'warning';
            $messages[] = 'Title is too short (under 30 characters).';
        } elseif ($len > 60) {
            $status = 'warning';
            $messages[] = 'Title exceeds 60 characters and may be truncated in search results.';
        } else {
            $messages[] = 'Title length looks good.';
        }

        if ($focusKeywords) {
            $inTitle = array_filter($focusKeywords, fn ($kw) => $kw && Str::contains(Str::lower($title), Str::lower($kw)));
            if (count($inTitle) === 0) {
                $status = $status === 'ok' ? 'warning' : $status;
                $messages[] = 'No focus keyword found in the title.';
            } else {
                $messages[] = 'Focus keyword found in title: ' . implode(', ', $inTitle) . '.';
            }
        }

        $pixelWidth = $this->estimatePixelWidth($title);
        if ($pixelWidth > 580) {
            $status = $status === 'ok' ? 'warning' : $status;
            $messages[] = "Estimated pixel width ({$pixelWidth}px) may exceed the SERP limit.";
        }

        return [
            'status' => $status,
            'length' => $len,
            'pixel_width' => $pixelWidth,
            'messages' => $messages,
            'score' => $this->titleScore($title, $focusKeywords),
        ];
    }

    public function estimatePixelWidth(string $text): int
    {
        $widths = array_merge(
            array_fill_keys(str_split('eilou'), 2),
            array_fill_keys(str_split('fjrtI'), 3),
            array_fill_keys(str_split('abcdefghkmnopqsuvxyz'), 5),
            array_fill_keys(str_split('ABCDEFGHJKLMNOPQRSTUVWXYZ'), 8),
            array_fill_keys(str_split('0123456789'), 6)
        );
        $total = 0;
        foreach (mb_str_split($text) as $char) {
            $total += $widths[strtolower($char)] ?? 8;
        }
        return $total;
    }

    private function titleScore(?string $title, array $keywords): int
    {
        $title = trim($title ?? '');
        if ($title === '') return 0;
        $len = mb_strlen($title);
        $score = 60;
        if ($len >= 30 && $len <= 60) $score += 25;
        elseif ($len > 60) $score += 15;
        if ($keywords) {
            $score += count(array_filter($keywords, fn ($k) => $k && Str::contains(Str::lower($title), Str::lower($k)))) > 0 ? 15 : 0;
        }
        return min(100, $score);
    }

    // --- Meta description analysis ---
    public function analyzeDescription(?string $description, array $focusKeywords = []): array
    {
        $description = trim($description ?? '');
        $len = mb_strlen($description);
        $status = 'ok';
        $messages = [];

        if ($len === 0) {
            $status = 'danger';
            $messages[] = 'Meta description is missing.';
        } elseif ($len < 70) {
            $status = 'warning';
            $messages[] = 'Description is too short (under 70 characters).';
        } elseif ($len > 160) {
            $status = 'warning';
            $messages[] = 'Description exceeds 160 characters and may be truncated.';
        } else {
            $messages[] = 'Description length looks good.';
        }

        if ($focusKeywords) {
            $inDesc = array_filter($focusKeywords, fn ($kw) => $kw && Str::contains(Str::lower($description), Str::lower($kw)));
            if (count($inDesc) === 0) {
                $status = $status === 'ok' ? 'warning' : $status;
                $messages[] = 'No focus keyword found in the description.';
            } else {
                $messages[] = 'Focus keyword found in description.';
            }
        }

        return [
            'status' => $status,
            'length' => $len,
            'messages' => $messages,
            'score' => $this->descScore($description, $focusKeywords),
        ];
    }

    private function descScore(?string $description, array $keywords): int
    {
        $description = trim($description ?? '');
        if ($description === '') return 0;
        $len = mb_strlen($description);
        $score = 60;
        if ($len >= 70 && $len <= 160) $score += 25;
        elseif ($len > 160) $score += 15;
        if ($keywords) {
            $score += count(array_filter($keywords, fn ($k) => $k && Str::contains(Str::lower($description), Str::lower($k)))) > 0 ? 15 : 0;
        }
        return min(100, $score);
    }

    // --- Keyword analysis ---
    public function analyzeKeywords(array $focusKeywords, string $content = ''): array
    {
        $result = [];
        $words = preg_split('/\s+/', Str::lower(trim($content)));
        $totalWords = count($words);

        foreach (array_filter($focusKeywords) as $keyword) {
            $kw = Str::lower($keyword);
            $count = substr_count(Str::lower($content), $kw);
            $density = $totalWords > 0 ? round($count / $totalWords * 100, 2) : 0;

            $status = 'ok';
            if ($count === 0) {
                $status = 'danger';
            } elseif ($density > 3) {
                $status = 'warning';
            }

            $result[] = [
                'keyword' => $keyword,
                'count' => $count,
                'density' => $density,
                'status' => $status,
                'in_title' => false,
            ];
        }

        return $result;
    }

    // --- Content analysis ---
    public function analyzeContent(string $content): array
    {
        $wordCount = str_word_count(strip_tags($content));
        $headingCount = preg_match_all('/<h1[^>]*>/i', $content);
        $h2Count = preg_match_all('/<h2[^>]*>/i', $content);
        $imageCount = preg_match_all('/<img[^>]*>/i', $content);
        $videoCount = preg_match_all('/<video[^>]*>|iframe.*(youtube|vimeo)/i', $content);
        $linkCount = preg_match_all('/<a[^>]*>/i', $content);
        $tableCount = preg_match_all('/<table[^>]*>/i', $content);
        $listCount = preg_match_all('/<(ul|ol)[^>]*>/i', $content);
        $readingTime = $wordCount > 0 ? max(1, (int) ceil($wordCount / 200)) : 0;

        $missingAlt = 0;
        preg_match_all('/<img[^>]*>/i', $content, $images);
        foreach ($images[0] ?? [] as $img) {
            if (!preg_match('/alt=[\'"][^\'"]+/i', $img)) {
                $missingAlt++;
            }
        }

        return [
            'word_count' => $wordCount,
            'reading_time' => $readingTime,
            'h1_count' => $headingCount,
            'h2_count' => $h2Count,
            'image_count' => $imageCount,
            'missing_alt' => $missingAlt,
            'video_count' => $videoCount,
            'link_count' => $linkCount,
            'table_count' => $tableCount,
            'list_count' => $listCount,
            'has_h1' => $headingCount === 1,
            'has_multiple_h1' => $headingCount > 1,
            'missing_h1' => $headingCount === 0,
            'has_h2' => $h2Count > 0,
        ];
    }

    // --- Overall score ---
    public function calculateScore(?string $title, ?string $description, array $keywords, string $content = '', string $slug = ''): array
    {
        $titleAnalysis = $this->analyzeTitle($title, $keywords);
        $descAnalysis = $this->analyzeDescription($description, $keywords);
        $contentAnalysis = $this->analyzeContent($content);

        $checks = [
            'title' => ['pass' => $titleAnalysis['score'] >= 75, 'weight' => 20],
            'description' => ['pass' => $descAnalysis['score'] >= 75, 'weight' => 20],
            'keyword' => ['pass' => count(array_filter($keywords)) > 0, 'weight' => 15],
            'content' => ['pass' => $contentAnalysis['word_count'] >= 100, 'weight' => 15],
            'h1' => ['pass' => $contentAnalysis['has_h1'], 'weight' => 10],
            'slug' => ['pass' => $slug !== '' && !preg_match('/[A-Z\s]/', $slug), 'weight' => 10],
            'images' => ['pass' => $contentAnalysis['missing_alt'] === 0, 'weight' => 5],
            'canonical' => ['pass' => true, 'weight' => 5],
        ];

        $score = 0;
        foreach ($checks as $check) {
            if ($check['pass']) $score += $check['weight'];
        }

        return [
            'score' => min(100, $score),
            'grade' => $this->grade($score),
            'checks' => $checks,
            'title' => $titleAnalysis,
            'description' => $descAnalysis,
            'content' => $contentAnalysis,
        ];
    }

    public function grade(int $score): array
    {
        return match (true) {
            $score >= 90 => ['label' => 'Excellent', 'color' => 'green', 'indicator' => 'bg-green-500'],
            $score >= 70 => ['label' => 'Good', 'color' => 'yellow', 'indicator' => 'bg-yellow-500'],
            $score >= 50 => ['label' => 'Needs Improvement', 'color' => 'orange', 'indicator' => 'bg-orange-500'],
            default => ['label' => 'Poor', 'color' => 'red', 'indicator' => 'bg-red-500'],
        };
    }

    // --- Schema generation ---
    public function buildSchema(string $type, array $data = []): ?array
    {
        $website = SeoSetting::get('website_name', config('app.name'));
        $url = $data['url'] ?? url('/');
        $logo = $data['logo'] ?? SeoSetting::get('logo_url');

        return match ($type) {
            'Organization' => [
                '@type' => 'Organization',
                'name' => $data['name'] ?? $website,
                'alternateName' => SeoSetting::get('website_alternate_name') ?: null,
                'url' => $url,
                'logo' => $logo ?: null,
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => SeoSetting::get('local_phone') ?: null,
                    'contactType' => 'customer service',
                ],
            ],
            'Website' => [
                '@type' => 'WebSite',
                'name' => $website,
                'url' => $url,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $url . '/search?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            'WebPage' => [
                '@type' => 'WebPage',
                'name' => $data['title'] ?? $website,
                'url' => $url,
                'description' => $data['description'] ?? null,
            ],
            'Product' => $this->productSchema($data),
            'Article' => [
                '@type' => 'Article',
                'headline' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'image' => $data['image'] ?? null,
                'author' => ['@type' => 'Person', 'name' => $data['author'] ?? null],
                'datePublished' => $data['datePublished'] ?? null,
                'dateModified' => $data['dateModified'] ?? null,
                'mainEntityOfPage' => $url,
            ],
            'BlogPosting' => [
                '@type' => 'BlogPosting',
                'headline' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'image' => $data['image'] ?? null,
                'author' => ['@type' => 'Person', 'name' => $data['author'] ?? null],
                'datePublished' => $data['datePublished'] ?? null,
                'dateModified' => $data['dateModified'] ?? null,
            ],
            'FAQPage' => [
                '@type' => 'FAQPage',
                'mainEntity' => collect($data['faqs'] ?? [])->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['q'] ?? '',
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a'] ?? ''],
                ])->values()->toArray(),
            ],
            'BreadcrumbList' => [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($data['items'] ?? [])->values()->map(fn ($item, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $item['name'] ?? '',
                    'item' => $item['url'] ?? null,
                ])->toArray(),
            ],
            'LocalBusiness' => [
                '@type' => 'LocalBusiness',
                'name' => $data['name'] ?? $website,
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => SeoSetting::get('local_address'), 'addressLocality' => SeoSetting::get('local_city')],
                'telephone' => SeoSetting::get('local_phone'),
                'email' => SeoSetting::get('local_email'),
                'openingHours' => SeoSetting::get('local_hours'),
                'geo' => SeoSetting::get('local_lat') && SeoSetting::get('local_lng') ? ['@type' => 'GeoCoordinates', 'latitude' => SeoSetting::get('local_lat'), 'longitude' => SeoSetting::get('local_lng')] : null,
            ],
            'Person' => [
                '@type' => 'Person',
                'name' => $data['name'] ?? null,
                'url' => $data['url'] ?? null,
                'image' => $data['image'] ?? null,
            ],
            'Service' => [
                '@type' => 'Service',
                'name' => $data['name'] ?? null,
                'description' => $data['description'] ?? null,
                'provider' => ['@type' => 'Organization', 'name' => $website],
            ],
            default => null,
        };
    }

    public function productSchema(array $data): array
    {
        $schema = [
            '@type' => 'Product',
            'name' => $data['name'] ?? null,
            'image' => $data['image'] ?? null,
            'description' => $data['description'] ?? null,
            'sku' => $data['sku'] ?? null,
            'brand' => isset($data['brand']) ? ['@type' => 'Brand', 'name' => $data['brand']] : null,
            'offers' => isset($data['price']) ? [
                '@type' => 'Offer',
                'price' => $data['price'],
                'priceCurrency' => 'USD',
                'availability' => ($data['inStock'] ?? true) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'url' => $data['url'] ?? null,
            ] : null,
            'aggregateRating' => isset($data['rating'], $data['reviewCount']) && $data['reviewCount'] > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $data['rating'],
                'reviewCount' => $data['reviewCount'],
            ] : null,
        ];
        return array_filter($schema, fn ($v) => $v !== null);
    }

    // --- Robots.txt ---
    public function robotsTxt(): string
    {
        $lines = [];
        $userAgents = ['*'];
        foreach ($userAgents as $ua) {
            $lines[] = "User-agent: {$ua}";
            foreach (json_decode(SeoSetting::get('robots_disallow', '[]'), true) ?: [] as $path) {
                $lines[] = "Disallow: {$path}";
            }
            if (!json_decode(SeoSetting::get('robots_disallow', '[]'), true)) {
                $lines[] = 'Disallow:';
            }
        }
        $sitemapUrl = url('/sitemap.xml');
        $lines[] = '';
        $lines[] = "Sitemap: {$sitemapUrl}";
        return implode("\n", $lines);
    }

    // --- Sitemap entries ---
    public function sitemapEntries(): array
    {
        return app(\App\Services\Cache\CacheManager::class)->remember(
            'seo',
            'seo.sitemap',
            (int) \App\Models\CacheSetting::getValue('default_ttl', 300),
            fn () => $this->buildSitemapEntries()
        );
    }

    protected function buildSitemapEntries(): array
    {
        $entries = [];
        $items = \App\Models\SeoSitemapItem::where('include', true)->orderBy('priority', 'desc')->get();
        foreach ($items as $item) {
            $entries[] = [
                'loc' => $item->url,
                'lastmod' => $item->last_modified?->toAtomString(),
                'changefreq' => $item->change_frequency,
                'priority' => $item->priority,
            ];
        }

        // Auto products
        if (SeoSetting::get('sitemap_include_products', '1') === '1') {
            foreach (Product::where('status', 'published')->get() as $product) {
                $entries[] = [
                    'loc' => route('shop.product', $product->slug),
                    'lastmod' => $product->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }

        return $entries;
    }

    public function health(): array
    {
        $totalContent = \App\Models\Product::count() + \App\Models\Post::count();
        $withSeo = \App\Models\SeoMeta::whereNotNull('title')->count();
        $missingTitle = max(0, $totalContent - $withSeo);
        $score = $totalContent ? (int) round(($withSeo / $totalContent) * 100) : 0;

        return [
            'score' => $score,
            'missing_title' => $missingTitle,
            'redirects' => \App\Models\SeoRedirect::count(),
            'broken' => \App\Models\Seo404Log::count(),
        ];
    }
}
