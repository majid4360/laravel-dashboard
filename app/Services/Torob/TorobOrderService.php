<?php

namespace App\Services\Torob;

use App\Models\Order;
use App\Models\TorobShopSetting;
use Illuminate\Support\Carbon;

/**
 * Implements the Torob Order Tracking API:
 *   GET https://{host}/torob/v1/orders?purchase_timestamp_gt=...&limit=...
 *
 * - Only returns orders that carry a torob_clid (Torob-referred sales).
 * - Per-shop control: if orders_sync_enabled is false the endpoint must
 *   return HTTP 403 (shop generator requirement from the Torob spec).
 * - Results sorted ascending by purchase_timestamp.
 */
class TorobOrderService
{
    public function orders(TorobShopSetting $settings, string $purchaseTimestampGt, int $limit): array
    {
        $orders = Order::query()
            ->with(['items.product', 'payments'])
            ->whereNotNull('torob_clid')
            ->whereIn('status', ['completed', 'cancelled'])
            ->where('created_at', '>', Carbon::parse($purchaseTimestampGt)->toDateTimeString())
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        return $orders->map(fn (Order $order) => $this->map($order))->all();
    }

    public function map(Order $order): array
    {
        $status = in_array($order->status, ['cancelled'], true)
            ? 'cancelled'
            : 'completed';

        $payload = [
            'purchase_timestamp' => $order->created_at?->copy()->utc()->format('Y-m-d\TH:i:s.u\Z'),
            'last_updated_timestamp' => $order->updated_at?->copy()->utc()->format('Y-m-d\TH:i:s.u\Z'),
            'torob_clid' => $order->torob_clid,
            'status' => $status,
        ];

        // Monetary fields in Toman as integers (only when present).
        $subtotal = $order->subtotal ?? null;
        if ($subtotal !== null && (float) $subtotal > 0) {
            $payload['order_value'] = (int) round((float) $subtotal, 0);
        }

        $shipping = $order->shipping_fee ?? null;
        if ($shipping !== null && (float) $shipping > 0) {
            $payload['shipping_amount'] = (int) round((float) $shipping, 0);
        }

        $psp = $order->payment_method;
        if (is_string($psp) && $psp !== '') {
            $payload['psp'] = $psp;
        }

        $products = $order->items->map(function ($item) {
            $price = $item->price ?? 0;
            $product = $item->product;

            return [
                'product_url' => $product
                    ? rtrim(config('app.url'), '/').'/shop/'.$product->slug
                    : null,
                'product_price' => (int) round((float) $price, 0),
                'quantity' => (int) ($item->quantity ?? 1),
            ];
        })->filter(fn ($p) => $p['product_url'] !== null)->values()->all();

        if (count($products) > 0) {
            $payload['products'] = $products;
        }

        return $payload;
    }
}