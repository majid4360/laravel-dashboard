<?php

namespace App\Services\Checkout;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTimeline;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\ShippingMethod;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public function __construct(private Cart $cart, private PricingService $pricing)
    {
    }

    /**
     * @param array<string, mixed> $data
     * name, phone, email, customer_notes, billing[], shipping[], shippingMethodId,
     * paymentMethodSlug, couponCode, accept_terms
     */
    public function place(array $data): Order
    {
        $lines = $this->cart->items();
        if (empty($lines)) {
            throw new RuntimeException('Your cart is empty.');
        }

        $this->assertStock($lines);

        $customer = $this->resolveCustomer($data);

        $opts = [
            'country' => $data['billing']['country'] ?? '',
            'state' => $data['billing']['state'] ?? null,
            'city' => $data['billing']['city'] ?? null,
            'postal' => $data['billing']['postal_code'] ?? null,
            'couponCode' => $data['couponCode'] ?? null,
            'shippingMethodId' => $data['shippingMethodId'] ?? null,
        ];
        $price = $this->pricing->calculate($lines, $opts);

        $shippingMethod = $price['shippingMethodId']
            ? ShippingMethod::find($price['shippingMethodId'])
            : null;
        if (!$shippingMethod && count($price['shippingOptions'])) {
            throw new RuntimeException('No shipping method is available for this address.');
        }

        $paymentMethod = PaymentMethod::where('slug', $data['paymentMethodSlug'] ?? null)
            ->where('is_enabled', true)->first();
        if (!$paymentMethod) {
            throw new RuntimeException('Please choose a payment method.');
        }

        $checkoutKey = Str::uuid()->toString();

        $order = DB::transaction(function () use ($lines, $customer, $data, $price, $shippingMethod, $paymentMethod, $checkoutKey) {
            $this->lockAndReserve($lines);

            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod->slug,
                'shipping_method' => $shippingMethod->name,
                'shipping_zone' => $price['shippingZone'],
                'subtotal' => $price['subtotal'],
                'discount' => $price['discount'],
                'tax' => $price['tax'],
                'shipping_fee' => $price['shipping'],
                'total' => $price['total'],
                'coupon_code' => $price['couponCode'] ?: null,
                'billing_address' => $this->billingArray($data),
                'shipping_address' => $this->shippingArray($data),
                'customer_notes' => $data['customer_notes'] ?? null,
                'currency' => StoreSetting::getValue('currency', 'USD'),
                'placed_via' => 'web',
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 255),
                'checkout_key' => $checkoutKey,
            ]);

            $taxRate = $price['taxRate'];
            foreach ($lines as $line) {
                $lineTax = round($line['taxable'] ? $line['lineTotal'] * $taxRate : 0, 2);
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'name' => $line['name'],
                    'sku' => $line['sku'] ?: null,
                    'quantity' => $line['qty'],
                    'price' => $line['unitPrice'],
                    'discount' => 0,
                    'tax' => $lineTax,
                    'total' => round($line['lineTotal'] + $lineTax, 2),
                    'meta' => array_filter(['variation_id' => $line['variation_id'], 'attributes' => $line['variation']?->attributes ?? null]),
                ]);
            }

            if ($price['coupon']) {
                $price['coupon']->increment('used_count');
            }

            OrderTimeline::create([
                'order_id' => $order->id,
                'actor_type' => 'system',
                'event' => 'order.created',
                'description' => "Order {$order->order_number} placed via web checkout.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $order;
        });

        $this->applyFraudFlags($order);

        session()->push('my_orders', $order->order_number);
        $this->cart->clear();

        return $order;
    }

    /**
     * Resolve the customer for the order. When an authenticated user has a
     * linked customer record (phone verified at checkout), that customer wins.
     * Otherwise fall back to the classic firstOrCreate by phone/email so the
     * guest checkout flow keeps working.
     */
    private function resolveCustomer(array $data): Customer
    {
        $user = auth()->user();

        if ($user && $customer = $user->customer) {
            // Keep the customer record in sync with the checkout form.
            $customer->update(array_filter([
                'name' => $data['name'] ?? null,
                'phone' => $data['phone'] ?? ($user->phone ?? null),
                'email' => $data['email'] ?? ($user->email ?? null),
            ], fn ($v) => $v !== null && $v !== ''));

            return $customer;
        }

        return Customer::firstOrCreate(
            array_filter(['phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null]),
            [
                'name' => $data['name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
            ]
        );
    }

    private function assertStock(array $lines): void
    {
        foreach ($lines as $line) {
            if ($line['available'] !== null && $line['qty'] > $line['available']) {
                throw new RuntimeException("{$line['name']} is out of stock (only {$line['available']} available).");
            }
        }
    }

    private function lockAndReserve(array $lines): void
    {
        foreach ($lines as $line) {
            $product = Product::whereKey($line['product_id'])->lockForUpdate()->first();
            if (!$product) {
                continue;
            }
            $variation = $line['variation_id'] ? ProductVariation::find($line['variation_id']) : null;
            $available = $product->availableQuantity($variation);
            if ($available === null) {
                continue; // stock not managed
            }
            if ($line['qty'] > $available) {
                throw new RuntimeException("{$line['name']} is out of stock (only {$available} available).");
            }
            $product->reserved_stock = (float) $product->reserved_stock + $line['qty'];
            $product->save();
        }
    }

    private function applyFraudFlags(Order $order): void
    {
        $flags = [];
        $highValue = (float) StoreSetting::getValue('fraud_high_value_threshold', 0);
        if ($highValue > 0 && (float) $order->total >= $highValue) {
            $flags[] = 'high_value_order';
        }
        $billing = $order->billing_address;
        $shipping = $order->shipping_address;
        if ($shipping && ($shipping['country'] ?? '') !== '' && ($shipping['country'] ?? null) !== ($billing['country'] ?? null)) {
            $flags[] = 'different_billing_shipping_country';
        }
        if ($flags) {
            $order->update(['is_flagged' => true, 'fraud_flags' => $flags]);
        }
    }

    private function billingArray(array $data): array
    {
        return array_filter([
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'national_id' => $data['national_id'] ?? null,
            'vat_number' => $data['vat_number'] ?? null,
            'country' => $data['billing']['country'] ?? null,
            'state' => $data['billing']['state'] ?? null,
            'city' => $data['billing']['city'] ?? null,
            'postal_code' => $data['billing']['postal_code'] ?? null,
            'address_line_1' => $data['billing']['address_line_1'] ?? null,
            'address_line_2' => $data['billing']['address_line_2'] ?? null,
            'apartment' => $data['billing']['apartment'] ?? null,
        ]);
    }

    private function shippingArray(array $data): ?array
    {
        if (empty($data['shipToDifferent'])) {
            return null;
        }
        return array_filter([
            'receiver_name' => $data['shipping']['receiver_name'] ?? null,
            'phone' => $data['shipping']['phone'] ?? null,
            'country' => $data['shipping']['country'] ?? null,
            'state' => $data['shipping']['state'] ?? null,
            'city' => $data['shipping']['city'] ?? null,
            'postal_code' => $data['shipping']['postal_code'] ?? null,
            'address' => $data['shipping']['address'] ?? null,
            'notes' => $data['shipping']['notes'] ?? null,
        ]);
    }
}
