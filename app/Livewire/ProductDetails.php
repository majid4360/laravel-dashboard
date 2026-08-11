<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\FaqGroup;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTerm;
use App\Models\ProductQuestion;
use App\Models\ProductVariation;
use App\Models\SizeGuide;
use App\Models\StoreSetting;
use Livewire\Component;
use Livewire\WithPagination;

class ProductDetails extends Component
{
    use WithPagination;

    public ?Product $product = null;
    public array $gallery = [];
    public string $activeImage = '';
    public int $qty = 1;

    // variation selection
    public array $attributeGroups = []; // [{attribute, terms:[{name,color,image}]}]
    public array $selectedAttributes = []; // attr => term name
    public ?int $selectedVariationId = null;

    // resolved purchase data (from variation or meta)
    public ?string $displayPrice = null;
    public ?string $regularPrice = null;
    public ?string $salePrice = null;
    public ?string $sku = null;
    public ?string $stockStatus = null;
    public ?float $stockQty = null;

    // tabs
    public string $activeTab = 'description';

    // q&a
    public string $qaSearch = '';
    public string $qaName = '';
    public string $qaQuestion = '';

    // recently viewed
    public array $recentlyViewed = [];

    public function mount(string $slug): void
    {
        $this->product = Product::with([
            'meta',
            'brand',
            'categories.parent',
            'tags',
            'variations',
            'downloadables',
            'attributeMap.attribute',
            'attributeMap.term',
            'reviews.customer',
            'contentSections.items',
            'contentSections.media',
        ])->where('slug', $slug)->firstOrFail();

        $this->buildGallery();
        $this->buildAttributeGroups();
        $this->initSelectedVariation();
        $this->resolvePurchaseData();
        $this->trackRecentlyViewed();
    }

    // --- Gallery ---
    private function buildGallery(): void
    {
        $paths = [];
        if ($this->product->main_image) $paths[] = $this->product->main_image;
        foreach (($this->product->gallery_images ?? []) as $img) {
            if ($img && !in_array($img, $paths)) $paths[] = $img;
        }
        $this->gallery = $paths;
        $this->activeImage = $paths[0] ?? '';
    }

    public function selectImage(string $path): void
    {
        $this->activeImage = $path;
    }

    public function imageUrl(?string $path): string
    {
        if (!$path) return '';
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return \Illuminate\Support\Facades\Storage::url($path);
    }

    // --- Variations ---
    private function buildAttributeGroups(): void
    {
        if ($this->product->type !== 'variable') return;

        $order = [];
        $map = []; // attr => ['attribute' => name, 'terms' => [name => ['name','color','image']]]
        foreach ($this->product->variations as $variation) {
            foreach (($variation->attributes ?? []) as $attrName => $termName) {
                if (!isset($map[$attrName])) {
                    $map[$attrName] = ['attribute' => $attrName, 'terms' => []];
                    $order[] = $attrName;
                }
                if (!isset($map[$attrName]['terms'][$termName])) {
                    $map[$attrName]['terms'][$termName] = ['name' => $termName, 'color' => null, 'image' => null];
                }
            }
        }

        // enrich swatches from attribute terms
        $attrRows = ProductAttribute::whereIn('name', $order)->with('terms')->get();
        foreach ($attrRows as $attr) {
            foreach ($attr->terms as $term) {
                if (isset($map[$attr->name]['terms'][$term->name])) {
                    $map[$attr->name]['terms'][$term->name] = [
                        'name' => $term->name,
                        'color' => $term->color,
                        'image' => $term->image,
                    ];
                }
            }
        }

        $groups = [];
        foreach ($order as $name) {
            $groups[] = ['attribute' => $name, 'terms' => array_values($map[$name]['terms'])];
        }
        $this->attributeGroups = $groups;
    }

    private function initSelectedVariation(): void
    {
        $default = $this->product->variations->firstWhere('is_default', true) ?? $this->product->variations->first();
        if ($default) {
            foreach (($default->attributes ?? []) as $attrName => $termName) {
                $this->selectedAttributes[$attrName] = $termName;
            }
            $this->selectedVariationId = $default->id;
        }
    }

    public function selectVariation(string $attribute, string $term): void
    {
        $this->selectedAttributes[$attribute] = $term;
        $this->qty = 1;

        $match = null;
        foreach ($this->product->variations as $variation) {
            $attrs = $variation->attributes ?? [];
            $matches = true;
            foreach ($this->selectedAttributes as $attrName => $termName) {
                if (($attrs[$attrName] ?? null) !== $termName) {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                $match = $variation;
                break;
            }
        }
        $this->selectedVariationId = $match?->id;

        if ($match && $match->main_image && !in_array($match->main_image, $this->gallery)) {
            $this->gallery = array_merge([$match->main_image], $this->gallery);
            $this->activeImage = $match->main_image;
        }

        $this->resolvePurchaseData();
    }

    private function resolvePurchaseData(): void
    {
        $variation = $this->selectedVariationId
            ? $this->product->variations->firstWhere('id', $this->selectedVariationId)
            : null;
        $meta = $this->product->meta;

        if ($variation) {
            $this->sku = $variation->sku ?: $this->product->sku;
            $this->regularPrice = $variation->regular_price !== null ? (string) $variation->regular_price : null;
            $this->salePrice = $variation->sale_price !== null ? (string) $variation->sale_price : null;
            $this->stockStatus = $variation->stock_status ?: ($meta->stock_status ?? 'instock');
            $this->stockQty = $variation->stock_quantity !== null ? (float) $variation->stock_quantity : null;
        } else {
            $this->sku = $this->product->sku;
            $this->regularPrice = $meta?->regular_price !== null ? (string) $meta->regular_price : null;
            $this->salePrice = $meta?->sale_price !== null ? (string) $meta->sale_price : null;
            $this->stockStatus = $meta?->stock_status ?? 'instock';
            $this->stockQty = $meta?->manage_stock && $meta->stock_quantity !== null ? (float) $meta->stock_quantity : null;
        }

        $this->displayPrice = $this->salePrice ?? $this->regularPrice;
    }

    // --- Quantity ---
    public function incQty(): void
    {
        $max = $this->maxQty();
        if ($max === null || $this->qty < $max) {
            $this->qty++;
        }
    }

    public function decQty(): void
    {
        if ($this->qty > 1) {
            $this->qty--;
        }
    }

    public function setQty(int $q): void
    {
        $max = $this->maxQty();
        $this->qty = max(1, min($q, $max ?? PHP_INT_MAX));
    }

    public function maxQty(): ?int
    {
        return $this->stockStatus === 'instock' && $this->stockQty !== null ? max(1, (int) floor($this->stockQty)) : null;
    }

    public function isInStock(): bool
    {
        return $this->stockStatus === 'instock';
    }

    // --- Cart (shared service, consistent with Shop) ---
    public function addToCart(): void
    {
        if (!$this->isInStock()) {
            session()->flash('productMessage', 'This product is currently out of stock.');
            return;
        }
        $key = $this->selectedVariationId ? "v{$this->selectedVariationId}" : (string) $this->product->id;
        app(\App\Services\Checkout\Cart::class)->add($key, $this->qty);
        $this->dispatch('cart-updated');
        session()->flash('productMessage', 'Added to cart.');
    }

    public function buyNow(): void
    {
        $this->addToCart();
        $this->redirectRoute('checkout');
    }

    // --- Wishlist / Compare (session) ---
    public function toggleWishlist(): void
    {
        $list = session()->get('wishlist', []);
        if (in_array($this->product->id, $list)) {
            $list = array_values(array_filter($list, fn ($id) => $id !== $this->product->id));
        } else {
            $list[] = $this->product->id;
        }
        session()->put('wishlist', $list);
    }

    public function inWishlist(): bool
    {
        return in_array($this->product->id, session()->get('wishlist', []));
    }

    public function toggleCompare(): void
    {
        $list = session()->get('compare', []);
        if (in_array($this->product->id, $list)) {
            $list = array_values(array_filter($list, fn ($id) => $id !== $this->product->id));
        } else {
            $list[] = $this->product->id;
        }
        session()->put('compare', $list);
    }

    public function inCompare(): bool
    {
        return in_array($this->product->id, session()->get('compare', []));
    }

    // --- Q&A ---
    public function askQuestion(): void
    {
        $this->validate([
            'qaName' => 'required|string|max:255',
            'qaQuestion' => 'required|string|min:5|max:1000',
        ]);

        $this->product->questions()->create([
            'user_id' => auth()->id(),
            'name' => $this->qaName,
            'question' => $this->qaQuestion,
            'approved' => true,
        ]);

        $this->qaQuestion = '';
        session()->flash('productMessage', 'Your question has been submitted.');
    }

    public function helpful(int $id): void
    {
        ProductQuestion::where('id', $id)->increment('helpful_votes');
    }

    // --- Recently viewed ---
    private function trackRecentlyViewed(): void
    {
        $list = session()->get('recently_viewed', []);
        $list = array_values(array_filter($list, fn ($id) => $id !== $this->product->id));
        array_unshift($list, $this->product->id);
        $list = array_slice($list, 0, 8);
        session()->put('recently_viewed', $list);
        $this->recentlyViewed = $list;
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function render()
    {
        $product = $this->product;
        $meta = $product->meta;
        $brand = $product->brand;

        // FAQ (product/category/brand/global)
        $faqs = collect();
        $faqGroups = FaqGroup::with('activeItems')->where('status', 'active')->get();
        foreach ($faqGroups as $group) {
            $productAssigned = $group->products()->whereKey($product->id)->exists();
            $categoryAssigned = $group->categories()->whereIn('categories.id', $product->categories->pluck('id'))->exists();
            $brandAssigned = $brand ? $group->brands()->whereKey($brand->id)->exists() : false;
            if ($productAssigned || $categoryAssigned || $brandAssigned || $group->isGlobal()) {
                foreach ($group->activeItems as $item) {
                    $faqs->push(['q' => $item->question, 'a' => $item->answer ?? '']);
                }
            }
        }

        // Size guides assigned to product categories or brand
        $sizeGuides = SizeGuide::where('status', 'active')
            ->where(function ($q) use ($product, $brand) {
                $q->whereHas('categories', fn ($cq) => $cq->whereIn('categories.id', $product->categories->pluck('id')));
                if ($brand) {
                    $q->orWhere('brand_id', $brand->id);
                }
            })
            ->with('columns', 'rows', 'images')
            ->get();

        // Q&A
        $questions = $product->questions()
            ->where('approved', true)
            ->when($this->qaSearch, fn ($q) => $q->where('question', 'like', '%' . $this->qaSearch . '%'))
            ->orderByDesc('created_at')
            ->paginate(5, pageName: 'qaPage');

        // Related
        $categoryIds = $product->categories->pluck('id');
        $related = Product::with('meta')
            ->where('id', '!=', $product->id)
            ->where(function ($q) use ($categoryIds, $brand) {
                $q->whereHas('categories', fn ($cq) => $cq->whereIn('categories.id', $categoryIds));
                if ($brand) {
                    $q->orWhere('brand_id', $brand->id);
                }
            })
            ->orderByDesc('views')
            ->take(8)
            ->get();

        // Recently viewed products
        $recentlyViewedProducts = count($this->recentlyViewed)
            ? Product::with('meta')->whereIn('id', $this->recentlyViewed)->get()->sortBy(fn ($p) => array_search($p->id, $this->recentlyViewed))
            : collect();

        // Content sections
        $sections = $product->contentSections;

        // Shipping info from store settings
        $storeSettings = StoreSetting::allSettings();

        // Breadcrumb
        $breadcrumbs = collect([['name' => 'Home', 'url' => route('shop')]]);
        $category = $product->categories->first();
        if ($category) {
            $chain = collect([$category]);
            $current = $category->parent;
            while ($current) {
                $chain->prepend($current);
                $current = $current->parent;
            }
            foreach ($chain as $cat) {
                $breadcrumbs->push(['name' => $cat->name, 'url' => '#']);
            }
        }
        $breadcrumbs->push(['name' => $product->name, 'url' => null]);

        // Product info list
        $productInfo = [
            'Brand' => $brand?->name,
            'SKU' => $this->sku,
            'Availability' => ucwords(str_replace('_', ' ', $this->stockStatus)),
            'Weight' => $meta?->weight !== null ? $meta->weight . ' kg' : null,
            'Dimensions' => $meta?->length ? ($meta->length . ' × ' . $meta->width . ' × ' . $meta->height . ' cm') : null,
            'Tax Status' => $meta?->tax_status ? ucwords(str_replace('_', ' ', $meta->tax_status)) : null,
        ];

        return view('livewire.product-details', [
            'product' => $product,
            'brand' => $brand,
            'meta' => $meta,
            'faqs' => $faqs,
            'sizeGuides' => $sizeGuides,
            'questions' => $questions,
            'related' => $related,
            'recentlyViewedProducts' => $recentlyViewedProducts,
            'sections' => $sections,
            'storeSettings' => $storeSettings,
            'breadcrumbs' => $breadcrumbs,
            'productInfo' => array_filter($productInfo),
            'discountPercent' => $this->discountPercent(),
            'savings' => $this->savings(),
            'shareUrl' => url()->current(),
            'isInWishlist' => $this->inWishlist(),
            'isInCompare' => $this->inCompare(),
            'maxQty' => $this->maxQty(),
            'inStock' => $this->isInStock(),
        ]);
    }

    private function discountPercent(): ?int
    {
        if (!$this->salePrice || !$this->regularPrice || (float) $this->regularPrice <= 0) return null;
        $discount = round((1 - ((float) $this->salePrice / (float) $this->regularPrice)) * 100);
        return $discount > 0 ? $discount : null;
    }

    private function savings(): ?float
    {
        if (!$this->salePrice || !$this->regularPrice) return null;
        $saving = (float) $this->regularPrice - (float) $this->salePrice;
        return $saving > 0 ? $saving : null;
    }
}
