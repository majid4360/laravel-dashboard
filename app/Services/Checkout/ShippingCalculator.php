<?php

namespace App\Services\Checkout;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;

/**
 * Matches cart lines to shipping zones and computes per-method costs.
 * ponytail: zone state/city/postal matching is a contains-or-empty heuristic;
 * add postal range matching if real shipping rules demand it.
 */
class ShippingCalculator
{
    /**
     * @param array<int, array<string, mixed>> $lines
     * @return array<int, array<string, mixed>> available [{id, name, cost, method}]
     */
    public function options(array $lines, string $country, ?string $state = null, ?string $city = null, ?string $postal = null): array
    {
        $subtotal = array_sum(array_map(fn ($l) => $l['lineTotal'], $lines));
        $weight = array_sum(array_map(fn ($l) => $l['weight'] * $l['qty'], $lines));

        $zones = ShippingZone::with('methods')->where('is_active', true)->orderBy('sort_order')->get();

        $options = [];
        foreach ($zones as $zone) {
            if (!$this->zoneMatches($zone, $country, $state, $city, $postal)) {
                continue;
            }
            foreach ($zone->methods->where('is_active', true)->sortBy('sort_order') as $method) {
                $cost = $this->methodCost($method, $subtotal, $weight);
                if ($cost === null) {
                    continue;
                }
                $options[] = [
                    'id' => $method->id,
                    'name' => $method->name,
                    'cost' => $cost,
                    'zone' => $zone->name,
                    'method' => $method,
                ];
            }
        }

        usort($options, fn ($a, $b) => $a['cost'] <=> $b['cost']);

        return $options;
    }

    private function zoneMatches(ShippingZone $zone, string $country, ?string $state, ?string $city, ?string $postal): bool
    {
        $country = strtoupper(trim($country));

        if (!empty($zone->countries) && !in_array($country, array_map('strtoupper', $zone->countries), true)) {
            return false;
        }
        if (!empty($zone->states) && (!$state || !in_array(strtoupper($state), array_map('strtoupper', $zone->states), true))) {
            return false;
        }
        if (!empty($zone->cities) && (!$city || !in_array(strtoupper($city), array_map('strtoupper', $zone->cities), true))) {
            return false;
        }
        if (!empty($zone->postal_codes) && (!$postal || !in_array(strtoupper($postal), array_map('strtoupper', $zone->postal_codes), true))) {
            return false;
        }
        return true;
    }

    private function methodCost(ShippingMethod $method, float $subtotal, float $weight): ?float
    {
        switch ($method->type) {
            case 'free_shipping':
                return $method->free_threshold !== null && $subtotal >= (float) $method->free_threshold ? 0.0 : null;
            case 'local_pickup':
                return (float) $method->cost;
            case 'weight_based':
                return $this->rateMatch($method->rates ?? [], $weight);
            case 'price_based':
            case 'table_rate':
                return $this->rateMatch($method->rates ?? [], $subtotal);
            case 'flat_rate':
            default:
                return (float) $method->cost;
        }
    }

    /**
     * rates: [{min, max, cost}]
     */
    private function rateMatch(array $rates, float $value): ?float
    {
        foreach ($rates as $rate) {
            $min = isset($rate['min']) && $rate['min'] !== '' ? (float) $rate['min'] : null;
            $max = isset($rate['max']) && $rate['max'] !== '' ? (float) $rate['max'] : null;
            if (($min === null || $value >= $min) && ($max === null || $value < $max)) {
                return (float) ($rate['cost'] ?? 0);
            }
        }
        return null;
    }
}
