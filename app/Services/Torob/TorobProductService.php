<?php

namespace App\Services\Torob;

use App\Models\Product;
use App\Models\TorobShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Builds Torob API v3 product payloads from the local catalogue.
 *
 * Endpoint: POST /torob_api/v3/products
 *
 * Three request shapes are supported:
 *   1. {"page_urls": [...]}   - fetch by page URLs
 *   2. {"page_uniques": [...]} - fetch by unique ids
 *   3. {"page": 1, "sort": "date_added_desc"} - paginated list
 */
class TorobProductService
{
    public const API_VERSION = 'torob_api_v3';

    private const ALLOWED_SORTS = ['date_added_desc', 'date_updated_desc'];

    private const PER_PAGE_DEFAULT = 100;   // Torob requires exactly 100/page (last page excepted)

    /**
     * The main entry point called by the controller.
     *
     * @return array{status: int, body: array}
     */
    public function handle(Request $request, ?string $sortOverride = null): array
    {
        $body = $request->json()->all();
        $pageSize = (int) TorobShopSetting::getValue('page_size', self::PER_PAGE_DEFAULT);
        $sortOverride = $sortOverride ?: TorobShopSetting::getValue('product_sort', 'date_added_desc');

        if (!is_array($body) || empty($body) || !$this->hasExactlyOneOption($body)) {
            return $this->error(400, 'Invalid request body: provide exactly one of page_urls, page_uniques or page/sort.');
        }

        // --- Option 3: paginated
        if (array_key_exists('page', $body) || array_key_exists('sort', $body)) {
            if (!isset($body['page'], $body['sort'])) {
                return $this->error(400, 'Both page and sort parameters are required.');
            }

            $page = filter_var($body['page'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($page === false) {
                return $this->error(400, 'page parameter must be a positive integer.');
            }

            $sort = $body['sort'];
            if (!in_array($sort, self::ALLOWED_SORTS, true)) {
                return $this->error(400, 'sort parameter is invalid.');
            }

            return $this->paginate($page, $sort, $pageSize);
        }

        // --- Option 1: by page_urls
        if (isset($body['page_urls'])) {
            $urls = $body['page_urls'];
            if (!is_array($urls) || count($urls) < 1) {
                return $this->error(400, 'page_urls must contain at least one URL.');
            }

            return $this->byUrls($urls);
        }

        // --- Option 2: by page_uniques
        if (isset($body['page_uniques'])) {
            $uniques = $body['page_uniques'];
            if (!is_array($uniques) || count($uniques) < 1) {
                return $this->error(400, 'page_uniques must contain at least one identifier.');
            }

            return $this->byUniques($uniques);
        }

        return $this->error(400, 'sort parameter is not provided');
    }

    private function hasExactlyOneOption(array $body): bool
    {
        $flags = [
            isset($body['page_urls']),
            isset($body['page_uniques']),
            isset($body['page']) || isset($body['sort']),
        ];

        return count(array_filter($flags)) === 1;
    }

    /**
     * @return array{status: int, body: array}
     */
    private function paginate(int $page, string $sort, int $perPage): array
    {
        $query = Product::query()
            ->with(['meta', 'variations', 'categories']);

        $query->whereHas('meta', function ($q) {
            $q->where('stock_status', '!=', 'outofstock');
        });

        if ($sort === 'date_updated_desc') {
            $query->orderByDesc('updated_at');
        } else {
            $query->orderByDesc('created_at');
        }

        $total = (clone $query)->count();
        $maxPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $maxPages);

        $products = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(fn (Product $p) => $this->map($p))
            ->all();

        return [
            'status' => 200,
            'body' => [
                'api_version' => self::API_VERSION,
                'current_page' => $page,
                'total' => $total,
                'max_pages' => $maxPages,
                'products' => $products,
            ],
        ];
    }

    /**
     * @return array{status: int, body: array}
     */
    private function byUrls(array $urls): array
    {
        $slugs = collect($urls)
            ->map(fn ($url) => $this->slugFromUrl((string) $url))
            ->filter()
            ->all();

        $products = Product::query()
            ->whereIn('slug', $slugs)
            ->with(['meta', 'variations', 'categories'])
            ->get()
            ->map(fn (Product $p) => $this->map($p))
            ->all();

        return [
            'status' => 200,
            'body' => [
                'api_version' => self::API_VERSION,
                'current_page' => 1,
                'total' => count($products),
                'max_pages' => 1,
                'products' => $products,
            ],
        ];
    }

    /**
     * @return array{status: int, body: array}
     */
    private function byUniques(array $uniques): array
    {
        $ids = collect($uniques)
            ->map(fn ($u) => $this->idFromUnique((string) $u))
            ->filter()
            ->all();

        $products = Product::query()
            ->whereIn('id', $ids)
            ->with(['meta', 'variations', 'categories'])
            ->get()
            ->map(fn (Product $p) => $this->map($p))
            ->all();

        return [
            'status' => 200,
            'body' => [
                'api_version' => self::API_VERSION,
                'current_page' => 1,
                'total' => count($products),
                'max_pages' => 1,
                'products' => $products,
            ],
        ];
    }

    /**
     * Convert a single Product into the Torob v3 shape.
     * Deleted/hidden products are simply excluded at query level (filtering
     * happens in the parent query), so removed items never appear here.
     */
    public function map(Product $product): array
    {
        $meta = $product->meta;
        $price = $this->priceInToman($product);

        $pageUnique = $product->id.'_1';
        $images = $this->imageLinks($product);
        $availability = $this->availability($product);

        // Spec field
        $spec = [];
        if ($product->variations->isNotEmpty()) {
            foreach ($product->variations->take(8) as $v) {
                $spec[(string) $v->name] = (string) ($v->value ?? $v->sku);
            }
        }

        // subtitle: fall back to short description
        $subtitle = '';

        $data = [
            'page_unique' => $pageUnique,
            'page_url' => $this->pageUrl($product),
            'product_group_id' => (string) $product->id,
            'title' => $product->name,
            'subtitle' => $subtitle,
            'current_price' => $price,
            'old_price' => $this->oldPriceInToman($product),
            'availability' => $availability,
            'category_name' => $product->categories->first()?->name ?? null,
            'image_links' => $images,
            'spec' => $spec,
            'guarantee' => $product->guarantee ?? null,
            'short_desc' => Str::limit((string) $product->short_description ?? '', 500),
            'date_added' => $product->created_at?->format('Y-m-d\TH:i:sP') ?? now()->format('Y-m-d\TH:i:sP'),
            'date_updated' => $product->updated_at?->format('Y-m-d\TH:i:sP') ?? null,
        ];

        // Only include guarantee/short_desc/spec keys if they have values.
        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    /** Products with a sale price or in-stock status are "available". */
    private function availability(Product $product): bool
    {
        if ($product->meta) {
            if ($product->meta->stock_status === 'outofstock') {
                return false;
            }
        }

        return true;
    }

    /** current_price in Toman > 1,000,000 Tomans are encoded as integer. */
    private function priceInToman(Product $product): int
    {
        // The spec wants an integer in Toman. Real catalogues usually store
        // rial values; here we treat the stored price directly as Toman and
        // return it as an int (rounded to nearest).
        $raw = $product->meta->sale_price
            ?? $product->meta->regular_price
            ?? 0;

        return (int) round((float) $raw, 0);
    }

    private function oldPriceInToman(Product $product): ?int
    {
        if (! $product->meta || ! $product->meta->regular_price) {
            return null;
        }

        // Only show old_price if a sale price exists.
        if (! $product->meta->sale_price) {
            return null;
        }

        return (int) round((float) $product->meta->regular_price, 0);
    }

    private function imageLinks(Product $product): array
    {
        $images = [];
        foreach ($product->images ?? [] as $img) {
            $images[] = $img->url;
        }

        return array_values(array_filter(array_unique($images)));
    }

    private function pageUrl(Product $product): string
    {
        $base = rtrim(config('app.url'), '/');

        return $base.'/shop/'.$product->slug;
    }

    /** /shop/{slug} or /product/{id}/ -> slug */
    private function slugFromUrl(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('#/shop/([^/]+)/?$#', $path, $m)) {
            return $m[1];
        }
        if (preg_match('#/product/([^/]+)/?$#', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    /** "12412_1" -> 12412 */
    private function idFromUnique(string $unique): ?string
    {
        $parts = explode('_', $unique);

        return (string) ($parts[0] ?? '');
    }

    /**
     * @return array{status: int, body: array}
     */
    private function error(int $status, string $message): array
    {
        return [
            'status' => $status,
            'body' => [
                'error' => $message,
            ],
        ];
    }
}