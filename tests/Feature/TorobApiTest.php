<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\TorobShopSetting;
use App\Services\Torob\TorobTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TorobApiTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'localhost';

    private function token(string $aud = self::HOST, int $ttl = 3600): string
    {
        return app(TorobTokenService::class)->issueDevToken($aud, $ttl);
    }

    private function validHeaders(): array
    {
        return [
            'X-Torob-Token' => $this->token(),
            'X-Torob-Token-Version' => '1',
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $settings = TorobShopSetting::current();
        $settings->update(['orders_sync_enabled' => true]);
        TorobShopSetting::flushCache();
    }

    // ------------------------------------------------------------------
    // Auth
    // ------------------------------------------------------------------

    public function test_products_endpoint_requires_token(): void
    {
        $this->postJson('/torob_api/v3/products', [
            'page' => 1,
            'sort' => 'date_added_desc',
        ])->assertStatus(401)
            ->assertJsonPath('error', 'X-Torob-Token header is required');
    }

    public function test_products_endpoint_rejects_bad_signature(): void
    {
        $bad = 'eyJhbGciOiJFZERTQSIsInR5cCI6IkpXVCJ9.eyJhdWQiOiJsb2NhbGhvc3QiLCJleHAiOjk5OTk5OTk5OTl9.bad-signature';

        $this->postJson('/torob_api/v3/products', ['page' => 1, 'sort' => 'date_added_desc'], [
            'X-Torob-Token' => $bad,
            'X-Torob-Token-Version' => '1',
        ])->assertStatus(401);
    }

    public function test_products_endpoint_rejects_wrong_audience(): void
    {
        $this->postJson('/torob_api/v3/products', ['page' => 1, 'sort' => 'date_added_desc'], [
            'X-Torob-Token' => $this->token('other-host.test'),
            'X-Torob-Token-Version' => '1',
        ])->assertStatus(401);
    }

    public function test_products_endpoint_rejects_unsupported_version(): void
    {
        $this->postJson('/torob_api/v3/products', ['page' => 1, 'sort' => 'date_added_desc'], [
            'X-Torob-Token' => $this->token(),
            'X-Torob-Token-Version' => '2',
        ])->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // Product Sync v3
    // ------------------------------------------------------------------

    public function test_products_endpoint_returns_paginated_catalog(): void
    {
        \App\Models\Product::factory(5)->create();

        $this->postJson('/torob_api/v3/products', [
            'page' => 1,
            'sort' => 'date_added_desc',
        ], $this->validHeaders())
            ->assertOk()
            ->assertJsonPath('api_version', 'torob_api_v3')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('total', 5)
            ->assertJsonPath('max_pages', 1)
            ->assertJsonCount(5, 'products');
    }

    public function test_products_endpoint_validates_payload(): void
    {
        $this->postJson('/torob_api/v3/products', [
            'page' => 1,
        ], $this->validHeaders())
            ->assertStatus(400)
            ->assertJsonPath('error', 'Both page and sort parameters are required.');
    }

    public function test_products_endpoint_records_sync_log(): void
    {
        \App\Models\Product::factory(2)->create();

        $this->postJson('/torob_api/v3/products', [
            'page' => 1,
            'sort' => 'date_added_desc',
        ], $this->validHeaders())->assertOk();

        $this->assertDatabaseHas('torob_sync_logs', [
            'direction' => 'in',
            'endpoint' => '/torob_api/v3/products',
            'status' => 'success',
            'records' => 2,
        ]);
    }

    // ------------------------------------------------------------------
    // Order Tracking v1
    // ------------------------------------------------------------------

    public function test_orders_endpoint_requires_purchase_timestamp(): void
    {
        $this->getJson('/torob/v1/orders', $this->validHeaders())
            ->assertStatus(400)
            ->assertJsonPath('error', 'purchase_timestamp_gt parameter is required');
    }

    public function test_orders_endpoint_returns_torob_orders(): void
    {
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com', 'phone' => '123']);

        Order::create([
            'customer_id' => $customer->id,
            'total' => 100,
            'subtotal' => 100,
            'status' => 'completed',
            'torob_clid' => 'clid-abc',
        ]);

        $this->getJson('/torob/v1/orders?purchase_timestamp_gt=2020-01-01T00:00:00Z&limit=10', $this->validHeaders())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.torob_clid', 'clid-abc')
            ->assertJsonPath('data.0.status', 'completed');

        $this->assertDatabaseHas('torob_sync_logs', [
            'direction' => 'in',
            'endpoint' => '/torob/v1/orders',
            'status' => 'success',
            'records' => 1,
        ]);
    }

    public function test_orders_endpoint_excludes_non_torob_orders(): void
    {
        $customer = Customer::create(['name' => 'Jane', 'email' => 'jane@example.com', 'phone' => '123']);

        Order::create([
            'customer_id' => $customer->id,
            'total' => 50,
            'status' => 'completed',
            // no torob_clid -> must be excluded
        ]);

        $this->getJson('/torob/v1/orders?purchase_timestamp_gt=2020-01-01T00:00:00Z', $this->validHeaders())
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_orders_endpoint_respects_disabled_sync(): void
    {
        $settings = TorobShopSetting::current();
        $settings->update(['orders_sync_enabled' => false]);
        TorobShopSetting::flushCache();

        $this->getJson('/torob/v1/orders?purchase_timestamp_gt=2020-01-01T00:00:00Z', $this->validHeaders())
            ->assertStatus(403)
            ->assertJsonPath('error', 'Order tracking is not enabled for this shop.');
    }

    public function test_orders_endpoint_validates_limit(): void
    {
        $this->getJson('/torob/v1/orders?purchase_timestamp_gt=2020-01-01T00:00:00Z&limit=99999', $this->validHeaders())
            ->assertStatus(400)
            ->assertJsonPath('error', 'limit must be an integer between 1 and 1000');
    }

    // ------------------------------------------------------------------
    // Token service
    // ------------------------------------------------------------------

    public function test_token_service_rejects_expired_token(): void
    {
        // -10s is inside the 60s leeway, so the token would still be accepted.
        // Expire it well beyond the leeway window.
        $expired = app(TorobTokenService::class)->issueDevToken(self::HOST, -3600);

        $this->postJson('/torob_api/v3/products', ['page' => 1, 'sort' => 'date_added_desc'], [
            'X-Torob-Token' => $expired,
            'X-Torob-Token-Version' => '1',
        ])->assertStatus(401);
    }
}