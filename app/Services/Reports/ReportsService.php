<?php

namespace App\Services\Reports;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PwaUsage;
use App\Models\Review;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Real-data report engine. Livewire renders what these methods return —
 * no queries live in the component.
 *
 * Definitions:
 *   gross revenue = sum(orders.total) excluding cancelled orders
 *   net revenue   = gross - refunds
 *   AOV           = revenue / completed+delivered orders
 *   new customer  = first order in period, customer created in period
 *   returning     = customer with an order in period who already existed
 *   conversion    = orders / unique visitors (PwaUsage visits)
 */
class ReportsService
{
    public const PERIODS = [
        'today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This week',
        'last_week' => 'Last week', 'this_month' => 'This month', 'last_month' => 'Last month',
        'this_quarter' => 'This quarter', 'last_quarter' => 'Last quarter',
        'this_year' => 'This year', 'last_year' => 'Last year', 'custom' => 'Custom',
    ];

    /**
     * @return array{label:string,from:Carbon,to:Carbon,prevFrom:Carbon,prevTo:Carbon}
     */
    public function period(string $key, ?string $from = null, ?string $to = null): array
    {
        $now = now();
        $customFrom = $from ? Carbon::parse($from)->startOfDay() : $now->copy()->subDays(29)->startOfDay();
        $customTo = $to ? Carbon::parse($to)->endOfDay() : $now->copy()->endOfDay();
        $range = $customTo->copy()->subDays($customFrom->diffInDays($customTo) + 1);

        [$from, $to, $pf, $pt] = match ($key) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), $now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay(), $now->copy()->subDays(2)->startOfDay(), $now->copy()->subDays(2)->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfDay(), $now->copy()->startOfWeek()->subWeek(), $now->copy()->startOfWeek()->subWeek()->endOfWeek()],
            'last_week' => [$now->copy()->startOfWeek()->subWeek(), $now->copy()->startOfWeek()->subWeek()->endOfWeek(), $now->copy()->startOfWeek()->subWeeks(2), $now->copy()->startOfWeek()->subWeeks(2)->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), $now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth()],
            'last_month' => [$now->copy()->subMonth()->startOfMonth(), $now->copy()->subMonth()->endOfMonth(), $now->copy()->subMonths(2)->startOfMonth(), $now->copy()->subMonths(2)->endOfMonth()],
            'this_quarter' => [$now->copy()->startOfQuarter(), $now->copy()->endOfDay(), $now->copy()->subQuarter()->startOfQuarter(), $now->copy()->subQuarter()->endOfQuarter()],
            'last_quarter' => [$now->copy()->subQuarter()->startOfQuarter(), $now->copy()->subQuarter()->endOfQuarter(), $now->copy()->subQuarters(2)->startOfQuarter(), $now->copy()->subQuarters(2)->endOfQuarter()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay(), $now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            'last_year' => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear(), $now->copy()->subYears(2)->startOfYear(), $now->copy()->subYears(2)->endOfYear()],
            default => [$customFrom, $customTo, $range, $customTo->copy()->subDays($customFrom->diffInDays($customTo) + 1)],
        };

        return ['label' => self::PERIODS[$key] ?? $key, 'from' => $from, 'to' => $to, 'prevFrom' => $pf, 'prevTo' => $pt];
    }

    /**
     * Current + previous period stats with percentage change.
     */
    public function overview(array $period, string $statusFilter = ''): array
    {
        $cur = $this->stats($period['from'], $period['to'], $statusFilter);
        $prev = $this->stats($period['prevFrom'], $period['prevTo'], $statusFilter);

        $out = [];
        foreach (array_keys($cur) as $key) {
            $out[$key] = $cur[$key];
            $out[$key . '_prev'] = $prev[$key];
            $out[$key . '_pct'] = $this->pct($cur[$key], $prev[$key]);
        }
        return $out;
    }

    private function stats(Carbon $from, Carbon $to, string $statusFilter = ''): array
    {
        $orders = Order::whereBetween('created_at', [$from, $to])
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter));

        $rows = (clone $orders)->get();
        $sold = $rows->where('status', '!=', 'cancelled');
        $revenue = (float) $sold->sum('total');
        $discount = (float) $sold->sum('discount');
        $shipping = (float) $sold->sum('shipping_fee');
        $tax = (float) $sold->sum('tax');
        $refunds = (float) \App\Models\Refund::whereBetween('created_at', [$from, $to])->sum('amount');
        $completed = $rows->whereIn('status', ['completed', 'delivered'])->count();

        $customerIds = $rows->pluck('customer_id')->unique();
        $customerRows = Customer::whereIn('id', $customerIds)->get()->keyBy('id');
        $new = $customerRows->where('created_at', '>=', $from)->count();
        $returning = max(0, $customerIds->count() - $new);

        $visitors = (int) PwaUsage::where('event', 'visit')->whereBetween('occurred_at', [$from, $to])->distinct('installation_id')->count('installation_id');

        return [
            'revenue' => $revenue,
            'net' => max(0, $revenue - $refunds),
            'orders' => $rows->count(),
            'completed' => $completed,
            'pending' => $rows->whereIn('status', ['pending', 'awaiting_payment', 'processing'])->count(),
            'cancelled' => $rows->where('status', 'cancelled')->count(),
            'refunded' => $rows->where('status', 'refunded')->count(),
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'refunds' => $refunds,
            'customers' => $customerIds->count(),
            'new_customers' => $new,
            'returning_customers' => $returning,
            'aov' => $completed > 0 ? round($revenue / $completed, 2) : 0.0,
            'visitors' => $visitors,
            'conversion' => $visitors > 0 ? round($rows->count() / $visitors * 100, 2) : 0.0,
        ];
    }

    /** @return array<int, array{ym:string,label:string,revenue:float,orders:int}> */
    public function monthlySeries(int $months = 13): array
    {
        return $this->bucket(Order::query(), 'month', now()->copy()->subMonths($months - 1)->startOfMonth(), now()->copy()->endOfDay());
    }

    /**
     * Revenue/orders trend within the current period, bucketed daily or monthly.
     */
    public function trend(array $period, string $granularity = 'daily'): array
    {
        $query = Order::whereBetween('created_at', [$period['from'], $period['to']])
            ->where('status', '!=', 'cancelled');
        return $this->bucket($query, $granularity, $period['from'], $period['to']);
    }

    private function bucket($query, string $granularity, Carbon $from, Carbon $to): array
    {
        $fmt = $granularity === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $grouped = (clone $query)
            ->selectRaw("DATE_FORMAT(created_at, '{$fmt}') as bucket, SUM(total) as revenue, COUNT(*) as orders")
            ->groupBy('bucket')->orderBy('bucket')->get();

        $keyed = $grouped->keyBy('bucket');

        $out = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $key = $granularity === 'month' ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $row = $keyed->get($key);
            $out[] = [
                'label' => $granularity === 'month' ? $cursor->format('M y') : $cursor->format('M j'),
                'revenue' => (float) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
            $cursor = $granularity === 'month' ? $cursor->addMonth() : $cursor->addDay();
        }
        return $out;
    }

    public function statusBreakdown(array $period): Collection
    {
        return Order::whereBetween('created_at', [$period['from'], $period['to']])
            ->selectRaw('status, COUNT(*) as total, SUM(total) as revenue')
            ->groupBy('status')->orderByDesc('total')->get();
    }

    public function topProducts(array $period, int $limit = 10): Collection
    {
        return \App\Models\OrderItem::with('product')
            ->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$period['from'], $period['to']])->where('status', '!=', 'cancelled'))
            ->selectRaw('product_id, SUM(quantity) as units, SUM(total) as revenue, COUNT(DISTINCT order_id) as orders')
            ->whereNotNull('product_id')
            ->groupBy('product_id')->orderByDesc('revenue')->limit($limit)->get();
    }

    public function categoryPerformance(array $period): Collection
    {
        $items = \App\Models\OrderItem::with('product.categories')
            ->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$period['from'], $period['to']])->where('status', '!=', 'cancelled'))
            ->get();

        $byCat = collect();
        $total = 0.0;
        foreach ($items as $item) {
            $cats = $item->product?->categories ?? collect();
            $name = $cats->isNotEmpty() ? $cats->first()->name : 'Other';
            $total += (float) $item->total;
            $row = $byCat->get($name) ?? ['revenue' => 0.0, 'units' => 0];
            $row['revenue'] += (float) $item->total;
            $row['units'] += (float) $item->quantity;
            $byCat->put($name, $row);
        }
        return $byCat->map(fn ($r, $name) => ['name' => $name, 'revenue' => round($r['revenue'], 2), 'units' => $r['units'], 'pct' => $total > 0 ? round($r['revenue'] / $total * 100, 1) : 0])->sortByDesc('revenue')->values();
    }

    public function paymentBreakdown(array $period): Collection
    {
        return $this->groupBy('payment_method', $period);
    }

    public function shippingBreakdown(array $period): Collection
    {
        return $this->groupBy('shipping_method', $period);
    }

    private function groupBy(string $column, array $period): Collection
    {
        return Order::whereBetween('created_at', [$period['from'], $period['to']])
            ->where('status', '!=', 'cancelled')
            ->whereNotNull($column)
            ->selectRaw("{$column}, COUNT(*) as orders, SUM(total) as revenue")
            ->groupBy($column)->orderByDesc('revenue')->get();
    }

    public function customerSummary(array $period): array
    {
        $o = $this->overview($period);
        $totalCustomers = Customer::count();
        return [
            'total' => $totalCustomers,
            'new' => $o['new_customers'],
            'returning' => $o['returning_customers'],
            'avg_orders' => $o['customers'] > 0 ? round($o['orders'] / max(1, $o['customers']), 2) : 0,
            'avg_spend' => $o['customers'] > 0 ? round($o['revenue'] / $o['customers'], 2) : 0,
            'aov' => $o['aov'],
        ];
    }

    public function inventorySummary(): array
    {
        $products = \App\Models\Product::with('meta')->get();
        $low = $out = 0;
        foreach ($products as $p) {
            $avail = $p->availableQuantity();
            if ($avail !== null) {
                if ($avail <= 0) {
                    $out++;
                } elseif ($avail <= (float) ($p->meta?->low_stock_amount ?? $p->low_stock_threshold ?? 0)) {
                    $low++;
                }
            }
        }
        return [
            'products' => $products->count(),
            'low_stock' => $low,
            'out_of_stock' => $out,
            'total_stock' => (float) $products->sum('stock_qty'),
        ];
    }

    public function reviewSummary(): array
    {
        $reviews = Review::where('status', 'approved')->get();
        $dist = collect(range(5, 1))->mapWithKeys(fn ($s) => [$s => $reviews->where('rating', $s)->count()]);
        return [
            'average' => $reviews->count() ? round($reviews->avg('rating'), 1) : 0,
            'count' => $reviews->count(),
            'pending' => Review::where('status', '!=', 'approved')->count(),
            'distribution' => $dist,
        ];
    }

    public function couponSummary(): array
    {
        return Coupon::orderByDesc('used_count')->limit(10)->get()
            ->map(fn ($c) => ['code' => $c->code, 'used' => $c->used_count, 'limit' => $c->usage_limit, 'type' => $c->discount_type, 'amount' => $c->amount])
            ->all();
    }

    /**
     * Finance: net revenue, recorded expenses and profit.
     * Definition: profit = net revenue (revenue - refunds) - expenses. COGS is not
     * tracked (products have no cost price) — add a product cost field to include it.
     */
    public function financeStats(array $period): array
    {
        $o = $this->overview($period);
        // date column stores 'Y-m-d 00:00:00' so bind full Carbon bounds, not date-only strings
        $expenses = \App\Models\Expense::whereBetween('expense_date', [$period['from'], $period['to']]);
        $total = (float) (clone $expenses)->sum('amount');
        $byCategory = (clone $expenses)
            ->selectRaw("COALESCE(NULLIF(category, ''), 'Other') as category, SUM(amount) as amount, COUNT(*) as count")
            ->groupBy('category')->orderByDesc('amount')->get();

        $profit = $o['net'] - $total;
        return [
            'revenue' => $o['revenue'],
            'net' => $o['net'],
            'refunds' => $o['refunds'],
            'discount' => $o['discount'],
            'shipping' => $o['shipping'],
            'tax' => $o['tax'],
            'expenses' => $total,
            'profit' => round($profit, 2),
            'margin' => $o['net'] > 0 ? round($profit / $o['net'] * 100, 1) : 0.0,
            'byCategory' => $byCategory->toArray(),
        ];
    }

    /**
     * Traffic from real PWA usage records. No referrer/Utm is stored, so
     * acquisition channels can't be derived yet.
     */
    public function trafficStats(array $period): array
    {
        $base = PwaUsage::whereBetween('occurred_at', [$period['from'], $period['to']])->where('event', 'visit');
        $visitors = (int) (clone $base)->distinct('installation_id')->count('installation_id');
        $views = (int) (clone $base)->count();
        $avgPages = $visitors > 0 ? round($views / $visitors, 2) : 0.0;
        $orders = (int) Order::whereBetween('created_at', [$period['from'], $period['to']])->count();
        $conversion = $visitors > 0 ? round($orders / $visitors * 100, 2) : 0.0;

        $devices = (clone $base)
            ->selectRaw("COALESCE(NULLIF(device_type, ''), 'unknown') as device, COUNT(*) as views, COUNT(DISTINCT installation_id) as visitors")
            ->groupBy('device')->orderByDesc('views')->get();

        $topPages = (clone $base)
            ->selectRaw("path, COUNT(*) as views, COUNT(DISTINCT installation_id) as visitors")
            ->whereNotNull('path')->where('path', '!=', '')
            ->groupBy('path')->orderByDesc('views')->limit(20)->get();

        return [
            'visitors' => $visitors,
            'views' => $views,
            'sessions' => $visitors,
            'avg_pages' => $avgPages,
            'orders' => $orders,
            'conversion' => $conversion,
            'devices' => $devices->toArray(),
            'topPages' => $topPages->toArray(),
        ];
    }

    /**
     * Simple linear-trend forecast from the last N months (not hard-coded).
     */
    public function forecast(int $months = 6): array
    {
        $series = collect($this->monthlySeries($months));
        $y = $series->pluck('revenue')->values();
        $o = $series->pluck('orders')->values();
        $n = $y->count();

        if ($n < 2 || $y->sum() == 0) {
            return ['next_revenue' => 0.0, 'next_orders' => 0, 'growth' => 0.0, 'avg_monthly' => 0.0, 'yearly' => 0.0];
        }

        $slope = $this->slope(array_keys($y->all()), $y->all());
        $intercept = ($y->sum() - $slope * collect(range(1, $n))->sum()) / $n;
        $next = max(0, $intercept + $slope * ($n + 1));
        $ordersSlope = $this->slope(array_keys($o->all()), $o->all());
        $ordersIntercept = ($o->sum() - $ordersSlope * collect(range(1, $n))->sum()) / $n;
        $nextOrders = max(0, (int) round($ordersIntercept + $ordersSlope * ($n + 1)));

        $last = (float) $y->last();
        $growth = $last > 0 ? round(($next - $last) / $last * 100, 1) : 0.0;

        $yearly = 0.0;
        for ($i = $n + 1; $i <= $n + 12; $i++) {
            $yearly += max(0, $intercept + $slope * $i);
        }

        return [
            'next_revenue' => round($next, 2),
            'next_orders' => $nextOrders,
            'growth' => $growth,
            'avg_monthly' => round($y->sum() / $n, 2),
            'yearly' => round($yearly, 2),
        ];
    }

    private function slope(array $x, array $y): float
    {
        $sx = array_sum($x);
        $sy = array_sum($y);
        $sxy = 0;
        $sxx = 0;
        $n = count($x);
        foreach ($x as $i => $xv) {
            $sxy += $xv * $y[$i];
            $sxx += $xv * $xv;
        }
        $den = $n * $sxx - $sx * $sx;
        return $den != 0 ? ($n * $sxy - $sx * $sy) / $den : 0;
    }

    public function targetInfo(int $months = 12): array
    {
        // Target = average of the last N months' total sales (data-driven, not a fixed setting).
        $series = collect($this->monthlySeries($months));
        $target = round((float) $series->avg('revenue'), 2);

        $month = now()->startOfMonth();
        $current = (float) Order::whereBetween('created_at', [$month, now()])->where('status', '!=', 'cancelled')->sum('total');
        $today = (float) Order::whereDate('created_at', now()->toDateString())->where('status', '!=', 'cancelled')->sum('total');
        $yesterday = (float) Order::whereDate('created_at', now()->subDay()->toDateString())->where('status', '!=', 'cancelled')->sum('total');

        $pct = $target > 0 ? round($current / $target * 100, 1) : 0.0;
        $todayPct = $yesterday > 0 ? round(($today - $yesterday) / $yesterday * 100, 1) : null;
        $day = now()->day;
        $daysInMonth = now()->daysInMonth;
        $projected = $day > 0 ? round($current / $day * $daysInMonth, 2) : 0.0;

        return [
            'target' => $target,
            'current' => $current,
            'today' => $today,
            'yesterday' => $yesterday,
            'today_pct' => $todayPct,
            'pct' => $pct,
            'remaining' => max(0, $target - $current),
            'projected' => $projected,
            'diff' => round($projected - $target, 2),
        ];
    }

    public function exportRows(array $period, string $statusFilter = ''): array
    {
        $orders = Order::with('customer')->whereBetween('created_at', [$period['from'], $period['to']])
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))->get();

        $rows = [['Order', 'Date', 'Customer', 'Status', 'Payment', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total']];
        foreach ($orders as $o) {
            $rows[] = [
                $o->order_number, $o->created_at->format('Y-m-d H:i'), $o->customer?->name ?? '',
                $o->status, $o->payment_method, $o->subtotal, $o->discount, $o->shipping_fee, $o->tax, $o->total,
            ];
        }
        return $rows;
    }

    private function pct(float $current, float $previous): ?float
    {
        if ($previous == 0) {
            return $current != 0 ? null : 0.0;
        }
        return round(($current - $previous) / $previous * 100, 2);
    }
}
