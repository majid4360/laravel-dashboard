<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use Illuminate\Database\Seeder;

/**
 * Fill the reports dashboard with ~13 months of realistic sales data so every
 * KPI, chart, forecast and target has something to show. Run with:
 *   php artisan db:seed --class=ReportsDemoSeeder
 * Safe to re-run: it creates new records rather than wiping anything.
 */
class ReportsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::with('meta')->inRandomOrder()->limit(40)->get();
        if ($products->isEmpty()) {
            $this->command->warn('No products found — seed products first (php artisan db:seed).');
            return;
        }

        $customers = collect();
        for ($i = 0; $i < 35; $i++) {
            $customers->push(Customer::create([
                'name' => fake()->name(),
                'phone' => '09' . random_int(10000000, 99999999),
                'email' => fake()->unique()->safeEmail(),
            ]));
        }

        $statuses = ['completed', 'delivered', 'processing', 'pending', 'shipped', 'cancelled', 'refunded'];
        $payments = ['cod', 'bank_transfer', 'cod', 'cod'];
        $shipping = ['Standard', 'Express', 'Standard', 'Local Pickup'];
        $paymentByStatus = [
            'completed' => 'paid', 'delivered' => 'paid', 'processing' => 'paid',
            'shipped' => 'paid', 'pending' => 'pending', 'cancelled' => 'pending', 'refunded' => 'refunded',
        ];
        $now = now();

        $orders = collect();
        for ($m = 0; $m < 13; $m++) {
            $monthStart = $now->copy()->subMonths($m)->startOfMonth();
            $count = random_int(3, 10);
            for ($j = 0; $j < $count; $j++) {
                $when = $monthStart->copy()
                    ->addDays(random_int(0, max(0, $monthStart->daysInMonth - 1)))
                    ->addHours(random_int(8, 20))->addMinutes(random_int(0, 59));
                if ($when->gt($now)) {
                    continue; // never seed future orders
                }

                $status = $statuses[array_rand($statuses)];
                $picked = $products->count() ? $products->random(random_int(1, min(3, $products->count()))) : collect();
                if ($picked instanceof Product) {
                    $picked = collect([$picked]);
                }

                $subtotal = 0.0;
                $lines = [];
                foreach ($picked as $p) {
                    $qty = random_int(1, 3);
                    $price = (float) ($p->meta?->sale_price ?? $p->meta?->regular_price ?? random_int(15, 400));
                    $subtotal += $price * $qty;
                    $lines[] = [$p, $price, $qty];
                }

                $discount = random_int(0, 1) ? round($subtotal * 0.10, 2) : 0.0;
                $shippingFee = in_array($status, ['cancelled', 'refunded'], true) ? 0.0 : 5.0;
                $tax = round(($subtotal - $discount) * 0.10, 2);
                $total = round($subtotal - $discount + $shippingFee + $tax, 2);

                $order = new Order([
                    'customer_id' => $customers->random()->id,
                    'status' => $status,
                    'payment_status' => $paymentByStatus[$status],
                    'payment_method' => $payments[array_rand($payments)],
                    'shipping_method' => $shipping[array_rand($shipping)],
                    'shipping_zone' => 'Default',
                    'subtotal' => round($subtotal, 2),
                    'discount' => $discount,
                    'shipping_fee' => $shippingFee,
                    'tax' => $tax,
                    'total' => $total,
                    'placed_via' => 'web',
                ]);
                $order->created_at = $when;
                $order->updated_at = $when;
                $order->save();

                foreach ($lines as [$p, $price, $qty]) {
                    $order->items()->create([
                        'product_id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->sku,
                        'quantity' => $qty,
                        'price' => $price,
                        'discount' => 0,
                        'tax' => round($price * $qty * 0.10, 2),
                        'total' => round($price * $qty + $price * $qty * 0.10, 2),
                    ]);
                }

                $orders->push($order);
            }
        }

        // Refunds on a handful of paid orders so finance/net show movement.
        $paid = $orders->whereIn('payment_status', ['paid'])->take(6);
        foreach ($paid as $o) {
            Refund::create([
                'order_id' => $o->id,
                'customer_id' => $o->customer_id,
                'amount' => round((float) $o->total * 0.5, 2),
                'type' => 'partial',
                'method' => 'manual',
                'status' => 'completed',
                'reason' => 'Demo refund',
                'created_at' => $o->created_at,
                'updated_at' => $o->created_at,
            ]);
        }

        // Expenses across the same window so profit/margin are meaningful.
        $expenseNames = [['Facebook ads', 'advertising'], ['Google ads', 'advertising'], ['Packaging', 'packaging'], ['Shipping labels', 'shipping'], ['Hosting', 'infrastructure'], ['Freelancer', 'labour']];
        for ($m = 0; $m < 13; $m++) {
            for ($i = 0; $i < random_int(0, 2); $i++) {
                [$name, $cat] = $expenseNames[array_rand($expenseNames)];
                $date = $now->copy()->subMonths($m)->startOfMonth()->addDays(random_int(1, 20));
                if ($date->gt($now)) {
                    continue;
                }
                Expense::create([
                    'name' => $name,
                    'category' => $cat,
                    'amount' => random_int(15, 150) + 0.50,
                    'expense_date' => $date,
                ]);
            }
        }

        $this->command->info("Seeded {$orders->count()} demo orders, {$paid->count()} refunds and demo expenses across the last 13 months.");
    }
}
