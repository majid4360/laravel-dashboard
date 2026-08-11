<?php

namespace App\Services\GlobalSearch;

use App\Models\User;

/**
 * Dashboard-wide search across the store's modules. Results are grouped by
 * category and each category is hidden unless the user can access its route.
 */
class GlobalSearch
{
    /** operator aliases -> category id */
    private const OPERATORS = [
        'product' => 'products', 'sku' => 'products',
        'order' => 'orders', 'customer' => 'customers',
        'page' => 'posts', 'post' => 'posts', 'blog' => 'posts',
        'service' => 'services', 'coupon' => 'coupons', 'review' => 'reviews',
        'faq' => 'faqs', 'guide' => 'size-guides', 'user' => 'users',
    ];

    /**
     * Categories the user may search (permission-gated).
     *
     * @return array<string, array{id: string, label: string, icon: string, permission: string}>
     */
    public function categories(User $user): array
    {
        $cats = [
            ['products', 'Products', '📦', 'products'],
            ['orders', 'Orders', '🧾', 'store.orders'],
            ['customers', 'Customers', '👥', 'store.customers'],
            ['posts', 'Blog Posts', '📄', 'posts'],
            ['services', 'Services', '💼', 'services'],
            ['coupons', 'Coupons', '🏷️', 'store.coupons'],
            ['reviews', 'Reviews', '⭐', 'store.reviews'],
            ['faqs', 'FAQs', '❓', 'faqs'],
            ['size-guides', 'Size Guides', '📏', 'size-guides'],
            ['shipping', 'Shipping', '🚚', 'store.shipping'],
            ['redirects', 'Redirects', '🔗', 'seo.redirects'],
            ['menus', 'Menus', '📑', 'menus'],
            ['users', 'Users', '👤', 'users'],
            ['returns', 'Returns', '↩️', 'store.returns'],
        ];

        $result = [];
        foreach ($cats as [$id, $label, $icon, $permission]) {
            if ($user->isSuperAdmin() || $user->hasAccess($permission)) {
                $result[$id] = ['id' => $id, 'label' => $label, 'icon' => $icon, 'permission' => $permission];
            }
        }
        return $result;
    }

    /**
     * @return array{category: string|null, q: string}
     */
    public function parseQuery(string $q): array
    {
        if (preg_match('/^([a-z]+):(.+)$/i', trim($q), $m)) {
            $cat = self::OPERATORS[strtolower($m[1])] ?? null;
            if ($cat) {
                return ['category' => $cat, 'q' => trim($m[2])];
            }
        }
        return ['category' => null, 'q' => trim($q)];
    }

    /**
     * @return array<string, array{category: string, icon: string, items: array}>
     */
    public function search(string $q, ?string $categoryId, User $user): array
    {
        $cats = $this->categories($user);
        if ($categoryId && isset($cats[$categoryId])) {
            $cats = [$categoryId => $cats[$categoryId]];
        }

        $groups = [];
        foreach ($cats as $id => $cat) {
            $method = \Illuminate\Support\Str::camel(str_replace('-', '_', $id)) . 'Search';
            if (!method_exists($this, $method)) {
                continue;
            }
            $items = $this->$method($q);
            if ($items) {
                $groups[$id] = ['category' => $cat['label'], 'icon' => $cat['icon'], 'items' => $items];
            }
        }
        return $groups;
    }

    private function productsSearch(string $q): array
    {
        return \App\Models\Product::with('meta')
            ->where(function ($b) use ($q) {
                $b->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            })
            ->limit(5)->get()
            ->map(fn ($p) => [
                'title' => $p->name,
                'subtitle' => 'SKU: ' . ($p->sku ?: '—') . ' · Stock: ' . $p->availableQuantity() ?? 0,
                'status' => $p->status,
                'url' => route('products.edit', $p->id),
                'updated' => $p->updated_at,
            ])->all();
    }

    private function ordersSearch(string $q): array
    {
        return \App\Models\Order::with('customer')
            ->where(function ($b) use ($q) {
                $b->where('order_number', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
            })
            ->limit(5)->get()
            ->map(fn ($o) => [
                'title' => $o->order_number,
                'subtitle' => $o->customer?->name . ' · $' . number_format($o->total, 2),
                'status' => $o->status,
                'url' => route('store.orders.detail', $o->id),
                'updated' => $o->updated_at,
            ])->all();
    }

    private function customersSearch(string $q): array
    {
        return \App\Models\Customer::where(function ($b) use ($q) {
            $b->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
        })
            ->limit(5)->get()
            ->map(fn ($c) => [
                'title' => $c->name,
                'subtitle' => $c->email . ($c->phone ? ' · ' . $c->phone : ''),
                'status' => $c->status,
                'url' => route('store.customers'),
                'updated' => $c->updated_at,
            ])->all();
    }

    private function postsSearch(string $q): array
    {
        return \App\Models\Post::where(function ($b) use ($q) {
            $b->where('title', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%");
        })
            ->limit(5)->get()
            ->map(fn ($p) => [
                'title' => $p->title,
                'subtitle' => $p->slug,
                'status' => $p->status,
                'url' => route('posts.edit', $p->id),
                'updated' => $p->updated_at,
            ])->all();
    }

    private function servicesSearch(string $q): array
    {
        return \App\Models\Service::where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($s) => [
                'title' => $s->name,
                'subtitle' => '$' . number_format($s->fee, 2) . ' · ' . ($s->category?->name ?? ''),
                'status' => $s->is_active ? 'active' : 'inactive',
                'url' => route('services'),
                'updated' => $s->updated_at,
            ])->all();
    }

    private function couponsSearch(string $q): array
    {
        return \App\Models\Coupon::where('code', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($c) => [
                'title' => $c->code,
                'subtitle' => $c->discount_type . ' ' . $c->amount . ($c->description ? ' · ' . $c->description : ''),
                'status' => $c->is_active ? 'active' : 'inactive',
                'url' => route('store.coupons'),
                'updated' => $c->updated_at,
            ])->all();
    }

    private function reviewsSearch(string $q): array
    {
        return \App\Models\Review::with('product', 'customer')
            ->where(function ($b) use ($q) {
                $b->where('content', 'like', "%{$q}%")->orWhere('comment', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%");
            })
            ->limit(5)->get()
            ->map(fn ($r) => [
                'title' => ($r->product?->name ?? 'Product') . ' — ' . ($r->customer?->name ?? 'Guest'),
                'subtitle' => str_repeat('★', (int) $r->rating),
                'status' => $r->status,
                'url' => route('store.reviews'),
                'updated' => $r->updated_at,
            ])->all();
    }

    private function faqsSearch(string $q): array
    {
        return \App\Models\FaqItem::where('question', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($f) => [
                'title' => $f->question,
                'subtitle' => $f->group?->name ?? '',
                'status' => $f->status,
                'url' => route('faqs'),
                'updated' => $f->updated_at,
            ])->all();
    }

    private function sizeGuidesSearch(string $q): array
    {
        return \App\Models\SizeGuide::where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($g) => [
                'title' => $g->name,
                'subtitle' => $g->description ?? '',
                'status' => $g->status,
                'url' => route('size-guides'),
                'updated' => $g->updated_at,
            ])->all();
    }

    private function shippingSearch(string $q): array
    {
        $zones = \App\Models\ShippingZone::where('name', 'like', "%{$q}%")->limit(5)->get();
        $methods = \App\Models\ShippingMethod::with('zone')->where('name', 'like', "%{$q}%")->limit(5)->get();

        $items = $zones->map(fn ($z) => [
            'title' => $z->name,
            'subtitle' => 'Shipping zone',
            'status' => $z->is_active ? 'active' : 'inactive',
            'url' => route('store.shipping'),
            'updated' => $z->updated_at,
        ]);
        $items = $items->concat($methods->map(fn ($m) => [
            'title' => $m->name,
            'subtitle' => 'Method · ' . ($m->zone?->name ?? ''),
            'status' => $m->is_active ? 'active' : 'inactive',
            'url' => route('store.shipping'),
            'updated' => $m->updated_at,
        ]));
        return $items->all();
    }

    private function redirectsSearch(string $q): array
    {
        return \App\Models\SeoRedirect::where('old_url', 'like', "%{$q}%")->orWhere('new_url', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($r) => [
                'title' => $r->old_url,
                'subtitle' => '→ ' . $r->new_url,
                'status' => $r->is_active ? 'active' : 'inactive',
                'url' => route('seo.redirects'),
                'updated' => $r->updated_at,
            ])->all();
    }

    private function menusSearch(string $q): array
    {
        $menus = \App\Models\Menu::where('name', 'like', "%{$q}%")->limit(5)->get();
        $items = \App\Models\MenuItem::with('menu')->where('title', 'like', "%{$q}%")->orWhere('url', 'like', "%{$q}%")->limit(5)->get();

        $rows = $menus->map(fn ($m) => [
            'title' => $m->name,
            'subtitle' => 'Menu',
            'status' => $m->status,
            'url' => route('menus'),
            'updated' => $m->updated_at,
        ]);
        $rows = $rows->concat($items->map(fn ($i) => [
            'title' => $i->title,
            'subtitle' => 'Item · ' . ($i->url ?: '') . ($i->menu ? ' · ' . $i->menu->name : ''),
            'status' => $i->visibility ?? 'visible',
            'url' => $this->itemHref($i->type, $i->url),
            'updated' => $i->updated_at,
        ]));
        return $rows->all();
    }

    private function usersSearch(string $q): array
    {
        return \App\Models\User::with('role')
            ->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
            ->limit(5)->get()
            ->map(fn ($u) => [
                'title' => $u->name,
                'subtitle' => $u->email . ' · ' . ($u->role?->name ?? ''),
                'status' => $u->role?->slug ?? 'user',
                'url' => route('users'),
                'updated' => $u->updated_at,
            ])->all();
    }

    /**
     * Resolve a menu item's destination the same way the sidebar does:
     * type "route" -> the named route, otherwise the raw url.
     */
    private function itemHref(?string $type, ?string $url): string
    {
        if ($type === 'route' && $url && \Illuminate\Support\Facades\Route::has($url)) {
            return route($url);
        }
        return $url ?: route('menus');
    }

    private function returnsSearch(string $q): array
    {
        return \App\Models\ReturnOrder::with('order')
            ->where('reason', 'like', "%{$q}%")->orWhere('details', 'like', "%{$q}%")
            ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$q}%"))
            ->limit(5)->get()
            ->map(fn ($r) => [
                'title' => 'Return ' . ($r->order?->order_number ?? '#' . $r->id),
                'subtitle' => $r->reason . ($r->status ? ' · ' . $r->status : ''),
                'status' => $r->status,
                'url' => route('store.returns'),
                'updated' => $r->updated_at,
            ])->all();
    }
}
