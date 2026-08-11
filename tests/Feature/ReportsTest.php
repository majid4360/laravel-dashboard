<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\PwaInstallation;
use App\Models\PwaUsage;
use App\Models\Refund;
use App\Models\Role;
use App\Models\User;
use App\Services\Reports\ReportsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    private function seedOrders(): Customer
    {
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com', 'phone' => '123']);
        Order::create(['customer_id' => $customer->id, 'total' => 100, 'subtotal' => 100, 'status' => 'completed']);
        Order::create(['customer_id' => $customer->id, 'total' => 50, 'subtotal' => 50, 'status' => 'cancelled']);
        Order::create(['customer_id' => $customer->id, 'total' => 30, 'subtotal' => 30, 'status' => 'pending']);
        return $customer;
    }

    public function test_overview_computes_revenue_orders_and_comparison(): void
    {
        $this->seedOrders();
        $svc = app(ReportsService::class);
        $period = $svc->period('this_month');
        $o = $svc->overview($period);

        // cancelled order excluded from revenue; all three counted as orders
        $this->assertSame(130.0, $o['revenue']);
        $this->assertSame(3, $o['orders']);
        $this->assertSame(1, $o['completed']);
        $this->assertSame(1, $o['cancelled']);
        $this->assertSame(1, $o['pending']);
        $this->assertSame(130.0, $o['aov']); // revenue / completed orders

        // previous period is empty -> pct null (new), not a division-by-zero
        $this->assertNull($o['revenue_pct']);
    }

    public function test_refunds_reduce_net_revenue(): void
    {
        $this->seedOrders();
        $svc = app(ReportsService::class);
        $period = $svc->period('this_month');

        Refund::create(['order_id' => Order::first()->id, 'amount' => 20, 'method' => 'manual']);

        $o = $svc->overview($period);
        $this->assertSame(130.0, $o['revenue']);
        $this->assertSame(20.0, $o['refunds']);
        $this->assertSame(110.0, $o['net']);
    }

    public function test_breakdowns_and_trend_return_real_data(): void
    {
        $this->seedOrders();
        $svc = app(ReportsService::class);
        $period = $svc->period('this_month');

        $statuses = $svc->statusBreakdown($period)->pluck('status');
        $this->assertContains('completed', $statuses);
        $this->assertContains('cancelled', $statuses);

        $trend = collect($svc->trend($period, 'daily'));
        $this->assertGreaterThan(0, $trend->sum('revenue'));
        $this->assertSame(2, $trend->sum('orders')); // cancelled excluded from trend

        $months = collect($svc->monthlySeries());
        $this->assertGreaterThan(0, $months->sum('revenue'));
    }

    public function test_reports_page_renders(): void
    {
        $this->actingAs($this->admin());
        $this->seedOrders();

        $this->get('/reports')->assertOk();
    }

    public function test_finance_profit_subtracts_expenses(): void
    {
        $this->seedOrders();
        Expense::create(['name' => 'Facebook ads', 'category' => 'advertising', 'amount' => 30, 'expense_date' => now()->toDateString()]);

        $svc = app(ReportsService::class);
        $f = $svc->financeStats($svc->period('this_month'));

        $this->assertSame(130.0, $f['revenue']);
        $this->assertSame(30.0, $f['expenses']);
        $this->assertSame(100.0, $f['profit']); // net (130) - expenses (30)
        $this->assertSame('advertising', $f['byCategory'][0]['category']);
    }

    public function test_forecast_returns_trend_based_values(): void
    {
        $this->seedOrders();
        $svc = app(ReportsService::class);
        $f = $svc->forecast(6);

        $this->assertArrayHasKey('next_revenue', $f);
        $this->assertArrayHasKey('next_orders', $f);
        $this->assertArrayHasKey('growth', $f);
        $this->assertGreaterThan(0.0, $f['avg_monthly']);
    }

    public function test_traffic_counts_real_pwa_usage(): void
    {
        $i1 = PwaInstallation::create(['token' => 't1', 'device_type' => 'mobile', 'status' => 'active', 'installed_at' => now()]);
        $i2 = PwaInstallation::create(['token' => 't2', 'device_type' => 'desktop', 'status' => 'active', 'installed_at' => now()]);
        foreach ([['i' => $i1, 'd' => 'mobile', 'p' => '/'], ['i' => $i1, 'd' => 'mobile', 'p' => '/shop'], ['i' => $i2, 'd' => 'desktop', 'p' => '/']] as $v) {
            PwaUsage::create(['installation_id' => $v['i']->id, 'event' => 'visit', 'device_type' => $v['d'], 'path' => $v['p'], 'occurred_at' => now()]);
        }

        $svc = app(ReportsService::class);
        $t = $svc->trafficStats($svc->period('this_month'));

        $this->assertSame(2, $t['visitors']);
        $this->assertSame(3, $t['views']);
        $this->assertSame(2, $t['devices'][0]['views']); // mobile first
        $this->assertSame(1, $t['devices'][1]['views']); // desktop
        $this->assertSame('/', $t['topPages'][0]['path']);
    }

    public function test_custom_period_respects_from_and_to_dates(): void
    {
        $svc = app(ReportsService::class);
        $p = $svc->period('custom', '2026-08-01', '2026-08-31');

        $this->assertSame('2026-08-01 00:00:00', $p['from']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-08-31 23:59:59', $p['to']->format('Y-m-d H:i:s'));
        $this->assertTrue($p['from']->lt($p['to']));
    }

    public function test_monthly_target_is_averaged_sales_and_reports_today(): void
    {
        $this->seedOrders();
        $svc = app(ReportsService::class);
        $t = $svc->targetInfo();

        $this->assertGreaterThan(0.0, $t['target']); // avg of monthly totals, not a manual setting
        $this->assertSame(130.0, $t['current']); // this month so far
        $this->assertSame(130.0, $t['today']); // all seeded orders are today
        $this->assertGreaterThanOrEqual(0.0, $t['pct']); // can exceed 100 when current > the average target
    }

    public function test_csv_export_returns_rows(): void
    {
        $this->actingAs($this->admin());
        $this->seedOrders();

        $response = $this->get('/reports/export?period=this_month');
        $response->assertOk();
        $this->assertStringContainsString('"Order","Date","Customer"', $response->getContent());
        $this->assertStringContainsString('"completed"', $response->getContent());
    }
}
