<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Services\Checkout\Cart;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Shop extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $categoryId = null;
    public ?float $minPrice = null;
    public ?float $maxPrice = null;
    public float $priceFloor = 0;
    public float $priceCeil = 1000;
    public bool $showCart = false;
    public array $cart = [];
    public string $sort = 'default';

    public const SORTS = [
        'default' => 'Default',
        'popular' => 'Most Popular',
        'viewed' => 'Most Viewed',
        'newest' => 'Newest',
        'price_desc' => 'Most Expensive',
        'price_asc' => 'Cheapest',
    ];

    public function mount(): void
    {
        $this->cart = app(Cart::class)->all();

        $bounds = DB::table('product_meta as pm')
            ->join('products as p', 'p.id', '=', 'pm.product_id')
            ->selectRaw('MIN(CAST(COALESCE(pm.sale_price, pm.regular_price) AS REAL)) as mn, MAX(CAST(COALESCE(pm.sale_price, pm.regular_price) AS REAL)) as mx')
            ->first();

        if ($bounds && $bounds->mn !== null) {
            $this->priceFloor = (float) floor($bounds->mn);
            $this->priceCeil = (float) ceil($bounds->mx);
            $this->minPrice = $this->priceFloor;
            $this->maxPrice = $this->priceCeil;
        }
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->resetPage();
    }

    public function applyPriceRange(): void
    {
        $this->minPrice = $this->minPrice !== null ? max($this->priceFloor, (float) $this->minPrice) : $this->priceFloor;
        $this->maxPrice = $this->maxPrice !== null ? min($this->priceCeil, (float) $this->maxPrice) : $this->priceCeil;

        if ($this->minPrice > $this->maxPrice) {
            [$this->minPrice, $this->maxPrice] = [$this->maxPrice, $this->minPrice];
        }
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryId = null;
        $this->minPrice = $this->priceFloor;
        $this->maxPrice = $this->priceCeil;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function addToCart(int $productId): void
    {
        $cart = app(Cart::class);
        $cart->add((string) $productId, 1);
        $this->cart = $cart->all();
        $this->dispatch('cart-updated');
    }

    public function updateQty(string $key, int $qty): void
    {
        $cart = app(Cart::class);
        $cart->updateQty($key, $qty);
        $this->cart = $cart->all();
        $this->dispatch('cart-updated');
    }

    public function removeFromCart(string $key): void
    {
        $cart = app(Cart::class);
        $cart->remove($key);
        $this->cart = $cart->all();
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        $query = Product::query()
            ->with('meta')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->categoryId, fn ($q) => $q->whereHas('categories', fn ($cq) => $cq->where('categories.id', $this->categoryId)))
            ->when($this->minPrice !== null, function ($q) {
                $q->whereHas('meta', fn ($mq) => $mq->whereRaw('CAST(COALESCE(sale_price, regular_price) AS REAL) >= ?', [$this->minPrice]));
            })
            ->when($this->maxPrice !== null, function ($q) {
                $q->whereHas('meta', fn ($mq) => $mq->whereRaw('CAST(COALESCE(sale_price, regular_price) AS REAL) <= ?', [$this->maxPrice]));
            });

        switch ($this->sort) {
            case 'popular':
                $query->orderByDesc('sold_count');
                break;
            case 'viewed':
                $query->orderByDesc('views');
                break;
            case 'newest':
                $query->orderByDesc('created_at');
                break;
            case 'price_desc':
                $query->whereHas('meta')->orderByRaw('(SELECT CAST(COALESCE(meta.sale_price, meta.regular_price) AS REAL) FROM product_meta meta WHERE meta.product_id = products.id) DESC');
                break;
            case 'price_asc':
                $query->whereHas('meta')->orderByRaw('(SELECT CAST(COALESCE(meta.sale_price, meta.regular_price) AS REAL) FROM product_meta meta WHERE meta.product_id = products.id) ASC');
                break;
            default:
                $query->orderByDesc('featured')->orderBy('name');
        }

        if ($this->search !== '') {
            $page = $this->getPage();
            $cacheKey = 'search.' . md5(json_encode([
                $this->search, $this->categoryId, $this->minPrice, $this->maxPrice, $this->sort, $page,
            ]));
            $ids = app(\App\Services\Cache\CacheManager::class)->remember(
                'search',
                $cacheKey,
                120,
                fn () => $query->pluck('id')->all()
            );
            $models = Product::with('meta')->whereIn('id', $ids)->get()
                ->sortBy(fn ($p) => array_search($p->id, $ids))->values();
            $products = new \Illuminate\Pagination\LengthAwarePaginator(
                $models,
                count($ids),
                12,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        } else {
            $products = $query->paginate(12);
        }

        $categories = Category::query()
            ->withCount('products')
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get();

        $cartItems = app(Cart::class)->items();
        $cartTotal = array_sum(array_map(fn ($i) => $i['lineTotal'], $cartItems));
        $cartCount = array_sum($this->cart);

        return view('livewire.shop', [
            'products' => $products,
            'categories' => $categories,
            'cartItems' => $cartItems,
            'cartTotal' => $cartTotal,
            'cartCount' => $cartCount,
        ]);
    }
}
