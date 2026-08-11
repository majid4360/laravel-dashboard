<?php

namespace App\Services\Checkout;

use App\Models\Coupon;
use App\Models\ShippingMethod;
use App\Models\Tax;

/**
 * Server-side price engine. All prices are recomputed from DB here —
 * the checkout never trusts a client-supplied subtotal.
 */
class PricingService
{
    public function __construct(private ShippingCalculator $shipping)
    {
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @param array<string, mixed> $opts country|state|city|postal|couponCode|shippingMethodId
     * @return array<string, mixed>
     */
    public function calculate(array $lines, array $opts = []): array
    {
        $subtotal = array_sum(array_map(fn ($l) => $l['lineTotal'], $lines));
        $country = $opts['country'] ?? '';
        $state = $opts['state'] ?? null;
        $city = $opts['city'] ?? null;
        $postal = $opts['postal'] ?? null;

        $coupon = null;
        $discount = 0.0;
        $freeShipping = false;
        $couponCode = $opts['couponCode'] ?? null;
        if ($couponCode) {
            $coupon = $this->validCoupon($couponCode, $subtotal);
            if ($coupon) {
                $freeShipping = $coupon->discount_type === 'free_shipping';
                $discount = $freeShipping
                    ? 0.0
                    : ($coupon->discount_type === 'percentage'
                        ? round($subtotal * (float) $coupon->amount / 100, 2)
                        : min((float) $coupon->amount, $subtotal));
            }
        }

        $shippingOptions = $this->shipping->options($lines, $country, $state, $city, $postal);
        $selected = null;
        if (($opts['shippingMethodId'] ?? null) !== null) {
            foreach ($shippingOptions as $o) {
                if ($o['id'] === (int) $opts['shippingMethodId']) {
                    $selected = $o;
                    break;
                }
            }
        }
        if ($selected === null && $shippingOptions) {
            $selected = $shippingOptions[0]; // cheapest
        }
        $shippingFee = $selected ? $selected['cost'] : 0.0;
        if ($freeShipping) {
            $shippingFee = 0.0;
        }

        $taxableSubtotal = array_sum(array_map(fn ($l) => $l['taxable'] ? $l['lineTotal'] : 0, $lines));
        $rate = $this->taxRate($country);
        $tax = round($taxableSubtotal * $rate, 2);

        $total = max(0, $subtotal - $discount) + $shippingFee + $tax;

        return [
            'lines' => $lines,
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'shipping' => round($shippingFee, 2),
            'tax' => $tax,
            'total' => round($total, 2),
            'coupon' => $coupon,
            'couponCode' => $couponCode,
            'freeShipping' => $freeShipping,
            'shippingOptions' => $shippingOptions,
            'shippingMethodId' => $selected['id'] ?? null,
            'shippingMethodName' => $selected['name'] ?? null,
            'shippingZone' => $selected['zone'] ?? null,
            'taxRate' => $rate,
        ];
    }

    public function validCoupon(?string $code, float $subtotal): ?Coupon
    {
        if (!$code) {
            return null;
        }
        $coupon = Coupon::where('code', $code)->where('is_active', true)->first();
        if (!$coupon) {
            return null;
        }
        if ($coupon->start_date && $coupon->start_date->isFuture()) {
            return null;
        }
        if ($coupon->expiry_date && $coupon->expiry_date->isPast()) {
            return null;
        }
        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return null;
        }
        if ($coupon->min_purchase !== null && $subtotal < (float) $coupon->min_purchase) {
            return null;
        }
        if ($coupon->max_purchase !== null && $subtotal > (float) $coupon->max_purchase) {
            return null;
        }
        return $coupon;
    }

    private function taxRate(string $country): float
    {
        $taxes = Tax::where('is_active', true)
            ->where(fn ($q) => $q->where('country', $country)->orWhere('country', '')->orWhereNull('country'))
            ->get();

        return (float) $taxes->sum('rate') / 100;
    }
}
