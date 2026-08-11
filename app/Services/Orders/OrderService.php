<?php

namespace App\Services\Orders;

use App\Models\InventoryLog;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderTimeline;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Refund;
use App\Models\User;
use App\Services\Push\PushService;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private PushService $push)
    {
    }

    public function addTimeline(Order $order, string $event, ?string $description = null, string $actorType = 'system', ?int $actorId = null, array $metadata = []): OrderTimeline
    {
        return OrderTimeline::create([
            'order_id' => $order->id,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'event' => $event,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    public function transitionStatus(Order $order, string $status, ?User $user = null, ?string $description = null): void
    {
        $old = $order->status;
        $order->update(['status' => $status]);

        if ($status === 'cancelled') {
            $order->update(['cancelled_at' => now()]);
            $this->handleCancelStock($order);
        }
        if ($status === 'delivered' || $status === 'completed') {
            $order->update(['delivered_date' => now()->toDateString()]);
        }

        $this->addTimeline($order, 'order.status',
            $description ?? "Status changed from {$old} to {$status}.",
            $user ? 'admin' : 'system', $user?->id);

        $user?->logActivity('order_status', "{$order->order_number} -> {$status}");
        $this->push->trigger('order.status', ['order_number' => $order->order_number, 'status' => $status]);
    }

    public function addNote(Order $order, string $body, ?User $user = null): OrderNote
    {
        $note = $order->notes()->create([
            'user_id' => $user?->id,
            'body' => $body,
        ]);
        $this->addTimeline($order, 'order.note', 'An internal note was added.', $user ? 'admin' : 'system', $user?->id);
        return $note;
    }

    public function updateShipment(Order $order, array $data, ?User $user = null): void
    {
        $order->update(array_intersect_key($data, array_flip([
            'shipping_status', 'warehouse', 'picker', 'packing_employee', 'quality_checker',
            'shipment_number', 'driver_name', 'driver_phone', 'vehicle_number', 'delivery_otp',
            'package_weight', 'package_dimensions', 'delivery_cost', 'shipping_notes',
            'tracking_number', 'tracking_carrier', 'tracking_url', 'shipment_date',
            'estimated_delivery', 'delivered_date',
        ])));

        if (!empty($data['tracking_number'])) {
            $this->addTimeline($order, 'order.shipped',
                "Tracking number {$data['tracking_number']} added (carrier: " . ($data['tracking_carrier'] ?? 'n/a') . ').',
                $user ? 'admin' : 'system', $user?->id);
            $this->push->trigger('order.shipped', ['order_number' => $order->order_number, 'tracking_number' => $data['tracking_number']]);
        }

        $user?->logActivity('order_shipment', "{$order->order_number} shipment updated");
    }

    /**
     * Deduct stock after a successful payment.
     */
    public function reduceStock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if (!$product) {
                    continue;
                }
                $qty = (float) $item->quantity;
                $this->adjustOnHand($product, $this->variationFor($item), -$qty, 'order', $order->order_number);
                $product->reserved_stock = max(0, (float) $product->reserved_stock - $qty);
                $product->sold_count = (int) $product->sold_count + (int) $qty;
                $product->save();
            }
        });
    }

    /**
     * Free a pending order's reservation (cancel before payment).
     */
    public function releaseReservation(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if (!$product || !$product->manage_stock) {
                    continue;
                }
                $product->reserved_stock = max(0, (float) $product->reserved_stock - (float) $item->quantity);
                $product->save();
            }
        });
    }

    /**
     * Put stock back after a refund/return.
     */
    public function restoreStock(Order $order, ?float $amount = null): void
    {
        DB::transaction(function () use ($order, $amount) {
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if (!$product) {
                    continue;
                }
                $ratio = $amount !== null && (float) $order->total > 0
                    ? min(1, $amount / (float) $order->total)
                    : 1;
                $qty = (float) $item->quantity * $ratio;
                if ($qty <= 0) {
                    continue;
                }
                $this->adjustOnHand($product, $this->variationFor($item), $qty, 'refund', $order->order_number);
                $product->sold_count = max(0, (int) $product->sold_count - (int) $qty);
                $product->save();
            }
        });
    }

    /**
     * @return array{Refund, Order}
     */
    public function refund(Order $order, float $amount, string $method, string $reason, ?User $user = null): array
    {
        $amount = round(max(0, $amount), 2);
        $paid = $order->paidAmount();
        $type = $amount >= (float) $order->total ? 'full' : 'partial';

        $refund = DB::transaction(function () use ($order, $amount, $method, $reason, $user, $paid, $type) {
            $this->restoreStock($order, $amount);

            $refund = $order->refunds()->create([
                'customer_id' => $order->customer_id,
                'processed_by' => $user?->id,
                'amount' => $amount,
                'type' => $type,
                'method' => $method,
                'status' => 'completed',
                'reason' => $reason,
                'metadata' => ['payment_status' => $order->payment_status],
            ]);

            if ($method === 'store_credit') {
                $order->customer?->update(['credit_balance' => (float) ($order->customer->credit_balance ?? 0) + $amount]);
            }

            $totalRefunded = $order->refunds()->sum('amount');
            $order->update([
                'payment_status' => $totalRefunded >= $paid ? 'refunded' : 'partially_refunded',
            ]);

            $this->addTimeline($order, 'order.refunded',
                "Refunded {$amount} ({$method}) - {$reason}", $user ? 'admin' : 'system', $user?->id);
            $this->push->trigger('order.refunded', ['order_number' => $order->order_number, 'amount' => $amount]);
            $user?->logActivity('order_refund', "{$order->order_number} refunded {$amount}");

            return $refund;
        });

        return [$refund, $order];
    }

    public function updateItemQty(Order $order, \App\Models\OrderItem $item, float $qty, ?User $user = null): void
    {
        $delta = $qty - (float) $item->quantity;
        if ($delta == 0) {
            return;
        }
        $this->adjustStock($order, $item, $delta);
        $item->update(['quantity' => $qty, 'total' => round((float) $item->price * $qty + (float) $item->tax, 2)]);
        $this->recalcTotals($order);
        $this->addTimeline($order, 'order.item_updated',
            "Quantity for {$item->name} changed to {$qty}.", 'admin', $user?->id);
    }

    public function removeItem(Order $order, \App\Models\OrderItem $item, ?User $user = null): void
    {
        $this->adjustStock($order, $item, -(float) $item->quantity);
        $item->delete();
        $this->recalcTotals($order);
        $this->addTimeline($order, 'order.item_removed',
            "{$item->name} removed from order.", 'admin', $user?->id);
    }

    public function addItem(Order $order, Product $product, float $qty, ?ProductVariation $variation = null, ?User $user = null): \App\Models\OrderItem
    {
        $price = $variation
            ? ($variation->sale_price ?? $variation->regular_price ?? $product->meta?->sale_price ?? $product->meta?->regular_price ?? 0)
            : ($product->meta?->sale_price ?? $product->meta?->regular_price ?? 0);

        $item = $order->items()->create([
            'product_id' => $product->id,
            'name' => $product->name . ($variation ? ' (' . collect($variation->attributes ?? [])->map(fn ($t, $a) => "$a: $t")->join(', ') . ')' : ''),
            'sku' => $variation?->sku ?: $product->sku,
            'quantity' => $qty,
            'price' => $price,
            'discount' => 0,
            'tax' => 0,
            'total' => round((float) $price * $qty, 2),
            'meta' => $variation ? ['variation_id' => $variation->id, 'attributes' => $variation->attributes] : null,
        ]);

        $this->adjustStock($order, $item, $qty);
        $this->recalcTotals($order);
        $this->addTimeline($order, 'order.item_added',
            "{$item->name} added (qty {$qty}).", 'admin', $user?->id);

        return $item;
    }

    public function recalcTotals(Order $order): void
    {
        $subtotal = $order->items->sum(fn ($i) => (float) $i->price * (float) $i->quantity);
        $tax = $order->items->sum(fn ($i) => (float) $i->tax);
        $order->update([
            'subtotal' => round($subtotal, 2),
            'tax' => round($tax, 2),
            'total' => round(max(0, $subtotal - (float) $order->discount) + (float) $order->shipping_fee + $tax, 2),
        ]);
    }

    /**
     * Move stock in/out to match an item edit. Paid orders move real stock;
     * pending orders only move the reservation.
     */
    private function adjustStock(Order $order, \App\Models\OrderItem $item, float $orderQtyDelta): void
    {
        if ($orderQtyDelta == 0) {
            return;
        }
        $product = Product::find($item->product_id);
        if (!$product) {
            return;
        }
        $variation = $this->variationFor($item);
        $paid = in_array($order->payment_status, ['paid', 'authorized'], true);

        if ($paid) {
            $this->adjustOnHand($product, $variation, -$orderQtyDelta, 'manual_adjustment', $order->order_number);
            $product->sold_count = max(0, (int) $product->sold_count - (int) $orderQtyDelta);
            $product->save();
        } else {
            $product->reserved_stock = max(0, (float) $product->reserved_stock - $orderQtyDelta);
            $product->save();
        }
    }

    /**
     * Move the authoritative on-hand stock field by $delta (negative = sold).
     * Logs to inventory_logs.
     */
    private function adjustOnHand(Product $product, ?ProductVariation $variation, float $delta, string $reason, string $reference): void
    {
        if ($delta == 0) {
            return;
        }
        if ($variation) {
            $before = (float) $variation->stock_quantity;
            $variation->stock_quantity = max(0, $before + $delta);
            $variation->save();
            $after = (float) $variation->stock_quantity;
        } elseif ($product->meta?->manage_stock && $product->meta->stock_quantity !== null) {
            $meta = $product->meta;
            $before = (float) $meta->stock_quantity;
            $meta->stock_quantity = max(0, $before + $delta);
            $meta->save();
            $after = (float) $meta->stock_quantity;
        } else {
            $before = (float) $product->stock_qty;
            $product->stock_qty = max(0, $before + $delta);
            $product->save();
            $after = (float) $product->stock_qty;
        }

        InventoryLog::create([
            'product_id' => $product->id,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'change' => $after - $before,
            'reason' => $reason,
            'reference' => $reference,
        ]);
    }

    private function variationFor(\App\Models\OrderItem $item): ?ProductVariation
    {
        $id = $item->meta['variation_id'] ?? null;
        return $id ? ProductVariation::find($id) : null;
    }

    private function handleCancelStock(Order $order): void
    {
        $paid = in_array($order->payment_status, ['paid', 'authorized'], true);
        if ($paid) {
            $this->restoreStock($order);
        } else {
            $this->releaseReservation($order);
        }
    }
}
