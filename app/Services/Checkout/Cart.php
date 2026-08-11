<?php

namespace App\Services\Checkout;

use App\Models\Product;
use App\Models\ProductVariation;

/**
 * Session-backed cart shared by Shop, ProductDetails and Checkout.
 * Keys: plain product id ("12") or variation key ("v5") for variable products.
 */
class Cart
{
    public const SESSION_KEY = 'shop_cart';

    public function all(): array
    {
        return session()->get(self::SESSION_KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->all());
    }

    public function isEmpty(): bool
    {
        return empty($this->all());
    }

    public function add(string $key, int $qty = 1): void
    {
        $cart = $this->all();
        $cart[$key] = ($cart[$key] ?? 0) + $qty;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function updateQty(string $key, int $qty): void
    {
        $cart = $this->all();
        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key] = $qty;
        }
        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(string $key): void
    {
        $cart = $this->all();
        unset($cart[$key]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Resolve raw cart into priced, stock-checked lines.
     *
     * @return array<int, array<string, mixed>>
     */
    public function items(): array
    {
        $items = [];
        foreach ($this->all() as $key => $qty) {
            $line = $this->resolve($key);
            if ($line === null) {
                continue;
            }
            $line['qty'] = (int) $qty;
            $line['unitPrice'] = (float) $line['price'];
            $line['available'] = $line['stockQty']; // null = not managed / unlimited
            $line['maxQty'] = $line['stockQty'] === null ? null : (int) floor($line['stockQty']);
            $line['lineTotal'] = $line['unitPrice'] * $line['qty'];
            $items[] = $line;
        }
        return $items;
    }

    public function total(): float
    {
        return array_sum(array_map(fn ($l) => $l['lineTotal'], $this->items()));
    }

    /**
     * @return array<string, mixed>|null resolved line (no qty)
     */
    private function resolve(string $key): ?array
    {
        if (str_starts_with($key, 'v')) {
            $variation = ProductVariation::with('product.meta')->find(substr($key, 1));
            if (!$variation) {
                return null;
            }
            $product = $variation->product;
            $price = $variation->sale_price ?? $variation->regular_price ?? $product->meta?->sale_price ?? $product->meta?->regular_price ?? 0;
            $suffix = collect($variation->attributes ?? [])->map(fn ($t, $a) => "$a: $t")->join(', ');
            return [
                'key' => $key,
                'product_id' => $product->id,
                'variation_id' => $variation->id,
                'name' => $product->name . ($suffix ? " ($suffix)" : ''),
                'sku' => $variation->sku ?: $product->sku,
                'image' => $variation->main_image ?: $product->main_image,
                'price' => $price,
                'regular' => $variation->regular_price ?? $product->meta?->regular_price,
                'taxable' => $this->isTaxable($product),
                'weight' => (float) $product->meta?->weight ?? 0,
                'stockQty' => $this->availableFor($product, $variation),
                'stock_status' => $variation->stock_status ?: $product->meta?->stock_status ?: 'instock',
                'product' => $product,
                'variation' => $variation,
            ];
        }

        $product = Product::with('meta')->find($key);
        if (!$product) {
            return null;
        }
        return [
            'key' => $key,
            'product_id' => $product->id,
            'variation_id' => null,
            'name' => $product->name,
            'sku' => $product->sku,
            'image' => $product->main_image,
            'price' => $product->meta?->sale_price ?? $product->meta?->regular_price ?? 0,
            'regular' => $product->meta?->regular_price,
            'taxable' => $this->isTaxable($product),
            'weight' => (float) $product->meta?->weight ?? 0,
            'stockQty' => $this->availableFor($product),
            'stock_status' => $product->meta?->stock_status ?: 'instock',
            'product' => $product,
            'variation' => null,
        ];
    }

    private function isTaxable(Product $product): bool
    {
        return ($product->meta?->tax_status ?? 'taxable') === 'taxable';
    }

    private function availableFor(Product $product, ?ProductVariation $variation = null): ?float
    {
        return $product->availableQuantity($variation);
    }
}
