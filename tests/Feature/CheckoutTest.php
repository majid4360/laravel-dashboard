<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\Checkout\Cart;
use App\Services\Checkout\CheckoutService;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): array
    {
        $product = Product::factory()->create([
            'stock_qty' => 10,
            'reserved_stock' => 0,
            'manage_stock' => true,
            'sold_count' => 0,
        ]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 20.00,
            'sale_price' => null,
            'tax_status' => 'taxable',
            'manage_stock' => true,
            'stock_quantity' => 10,
        ]);

        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);

        // 'cod' is seeded by the payment_methods migration; ensure it's usable.
        PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        return compact('product');
    }

    public function test_guest_can_place_order_and_stock_is_reserved(): void
    {
        ['product' => $product] = $this->seedCatalog();

        app(Cart::class)->add((string) $product->id, 2);

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe',
            'name' => 'Jane Doe', 'email' => 'jane@example.com', 'phone' => '5550001',
            'billing' => ['country' => 'US', 'state' => 'CA', 'city' => 'LA', 'postal_code' => '90001', 'address_line_1' => '1 Main St'],
            'shipToDifferent' => false,
            'paymentMethodSlug' => 'cod',
            'couponCode' => null,
        ]);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame('ORD-000001', $order->order_number);
        $this->assertSame(40.0, (float) $order->subtotal);   // 2 × 20
        $this->assertSame(5.0, (float) $order->shipping_fee);
        $this->assertSame(45.0, (float) $order->total);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('Default', $order->shipping_zone); // matched zone name saved on the order

        // stock reserved, not yet deducted
        $product->refresh();
        $this->assertEquals(10, (float) $product->stock_qty);
        $this->assertEquals(2, (float) $product->reserved_stock);

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2]);
        $this->assertDatabaseHas('order_timeline', ['order_id' => $order->id, 'event' => 'order.created']);
        $this->assertTrue(app(Cart::class)->isEmpty());

        // customer was created/linked to the order
        $this->assertSame('jane@example.com', $order->customer->email);
    }

    public function test_payment_confirm_deducts_stock_and_marks_paid(): void
    {
        ['product' => $product] = $this->seedCatalog();
        app(Cart::class)->add((string) $product->id, 1);
        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Oak'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        $this->assertNull(app(PaymentService::class)->initiate($order)); // COD = offline
        app(PaymentService::class)->markPaid($order);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);

        // meta manages stock: the meta count drops, products.stock_qty is not the source here
        $this->assertSame(9.0, (float) $product->meta->fresh()->stock_quantity);
        $this->assertSame(10.0, (float) $product->refresh()->stock_qty);
        $this->assertSame(0.0, (float) $product->reserved_stock);
        $this->assertSame(1, $product->sold_count);

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'success']);
    }

    public function test_refund_restores_stock(): void
    {
        $svc = app(\App\Services\Orders\OrderService::class);
        ['product' => $product] = $this->seedCatalog();
        app(Cart::class)->add((string) $product->id, 2);
        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);
        app(PaymentService::class)->markPaid($order);

        [$refund] = $svc->refund($order, 45.0, 'manual', 'customer request');

        $this->assertSame('full', $refund->type);
        $order->refresh();
        $this->assertSame('refunded', $order->payment_status);
        $this->assertDatabaseHas('refunds', ['order_id' => $order->id, 'amount' => 45.0]);
        $this->assertSame(10.0, (float) $product->meta->fresh()->stock_quantity);
    }

    public function test_product_stocked_in_meta_is_buyable_when_products_stock_qty_is_zero(): void
    {
        // the reported bug: shop shows "in stock" (meta), checkout said "only 0 available"
        $product = Product::factory()->create(['stock_qty' => 0, 'reserved_stock' => 0, 'manage_stock' => true, 'sold_count' => 0]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 15.00,
            'sale_price' => null,
            'manage_stock' => true,
            'stock_status' => 'instock',
            'stock_quantity' => 5,
            'tax_status' => 'taxable',
        ]);
        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);
        PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        // cart sees the meta stock, not the zeroed products.stock_qty
        $cart = app(Cart::class);
        $cart->add((string) $product->id, 2);
        $this->assertSame(5.0, $cart->items()[0]['available']);

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        $this->assertSame(30.0, (float) $order->subtotal); // 2 × 15, no exception thrown
        $this->assertSame(3.0, $product->fresh()->availableQuantity()); // 5 - 2 reserved
    }

    public function test_untracked_stock_instock_is_buyable_even_when_stock_qty_is_zero(): void
    {
        // manage_stock false + stock_status instock => buyable regardless of the stock column
        $product = Product::factory()->create(['stock_qty' => 0, 'reserved_stock' => 0, 'manage_stock' => false, 'sold_count' => 0]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 12.00, 'sale_price' => null,
            'manage_stock' => false, 'stock_status' => 'instock', 'stock_quantity' => 0, 'tax_status' => 'taxable',
        ]);
        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);
        PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        $cart = app(Cart::class);
        $cart->add((string) $product->id, 1);
        $this->assertNull($cart->items()[0]['available']); // unlimited

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        $this->assertSame(12.0, (float) $order->subtotal);
        $this->assertSame(0.0, (float) $product->fresh()->reserved_stock); // nothing reserved
    }

    public function test_meta_manage_stock_off_overrides_products_manage_stock_on(): void
    {
        // user's exact failing state: products.manage_stock=true (legacy col) + stock_qty=0,
        // but product form manage_stock=false + stock_status=instock => must be buyable
        $product = Product::factory()->create(['stock_qty' => 0, 'reserved_stock' => 0, 'manage_stock' => true, 'sold_count' => 0]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 14.00, 'sale_price' => null,
            'manage_stock' => false, 'stock_status' => 'instock', 'stock_quantity' => 0, 'tax_status' => 'taxable',
        ]);
        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);
        PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        $cart = app(Cart::class);
        $cart->add((string) $product->id, 1);
        $this->assertNull($cart->items()[0]['available']); // products.manage_stock must not block

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        $this->assertSame(14.0, (float) $order->subtotal);
    }

    public function test_simulate_bank_gateway_payment_flow(): void
    {
        $product = Product::factory()->create(['stock_qty' => 10, 'reserved_stock' => 0, 'manage_stock' => true, 'sold_count' => 0]);
        $product->meta()->updateOrCreate([], ['regular_price' => 100, 'sale_price' => null, 'manage_stock' => true, 'stock_status' => 'instock', 'stock_quantity' => 10, 'tax_status' => 'taxable']);

        $gateway = PaymentGateway::create(['name' => 'Simulate', 'slug' => 'simulate', 'is_enabled' => true, 'api_keys' => ['terminal_id' => 'test', 'username' => 'test', 'password' => 'test'], 'sort_order' => 1]);
        PaymentMethod::create(['name' => 'Simulate', 'slug' => 'simulate', 'gateway_id' => $gateway->id, 'is_enabled' => true, 'sort_order' => 1]);

        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);

        $cart = app(Cart::class);
        $cart->add((string) $product->id, 1);

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Majid', 'last_name' => 'Test', 'name' => 'Majid Test',
            'email' => 'majid@test.com', 'phone' => '0912',
            'billing' => ['country' => 'IR', 'city' => 'Tehran', 'postal_code' => '12345', 'address_line_1' => 'Test St'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'simulate',
        ]);

        $url = app(PaymentService::class)->initiate($order);
        $this->assertNotNull($url);
        $this->assertStringContainsString('/payment/simulate/', $url);

        $this->get($url)->assertRedirect(); // simulate callback confirms + redirects to thank-you

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertEquals(0, $product->fresh()->reserved_stock);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'success', 'gateway' => 'simulate']);
    }

    public function test_untracked_stock_outofstock_is_not_buyable(): void
    {
        $product = Product::factory()->create(['stock_qty' => 0, 'reserved_stock' => 0, 'manage_stock' => false, 'sold_count' => 0]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 12.00, 'sale_price' => null,
            'manage_stock' => false, 'stock_status' => 'outofstock', 'stock_quantity' => 0, 'tax_status' => 'taxable',
        ]);
        $zone = ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);
        PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        $cart = app(Cart::class);
        $cart->add((string) $product->id, 1);
        $this->assertSame(0.0, $cart->items()[0]['available']);

        $this->expectException(\RuntimeException::class);
        app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);
    }

    public function test_thank_you_and_account_order_pages_render_for_claimed_order(): void
    {
        ['product' => $product] = $this->seedCatalog();
        app(Cart::class)->add((string) $product->id, 1);
        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        // placement pushed the order number into the session, so both pages claim it
        $this->get('/checkout/thank-you/' . $order->order_number)->assertOk();
        $this->get('/account/orders/' . $order->order_number)->assertOk();
    }

    public function test_lowercase_zone_country_matches_uppercase_checkout_country(): void
    {
        // existing zone stored with lowercase "us"
        $zone = ShippingZone::create(['name' => 'US', 'countries' => ['us'], 'is_active' => true]);
        ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);

        $lines = [['lineTotal' => 40.0, 'weight' => 1, 'qty' => 1]];

        $options = app(ShippingCalculator::class)->options($lines, 'US', 'CA');

        $this->assertCount(1, $options);
        $this->assertSame('Standard', $options[0]['name']);
        $this->assertSame(5.0, $options[0]['cost']);
    }

    public function test_checkout_page_renders_with_cart_items(): void
    {
        ['product' => $product] = $this->seedCatalog();

        // Checkout is gated by phone verification, so use a verified customer.
        $role = Role::create([
            'name' => 'Customer',
            'slug' => 'customer',
            'description' => 'Regular customer with limited access',
            'is_super_admin' => false,
        ]);
        $user = User::factory()->create([
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'role_id' => $role->id,
        ]);

        $this->actingAs($user)
            ->withSession(['shop_cart' => [(string) $product->id => 1]])
            ->get('/checkout')
            ->assertOk();
    }

    public function test_admin_order_detail_page_renders(): void
    {
        $role = Role::create(['name' => 'Super', 'slug' => 'super-admin', 'is_super_admin' => true]);
        $user = User::factory()->create(['role_id' => $role->id]);
        // order_statuses.slug rows are seeded by their migration.

        ['product' => $product] = $this->seedCatalog();
        app(Cart::class)->add((string) $product->id, 1);
        $order = app(CheckoutService::class)->place([
            'first_name' => 'Jane', 'last_name' => 'Doe', 'name' => 'Jane Doe',
            'email' => 'jane@example.com', 'phone' => '123',
            'billing' => ['country' => 'US', 'city' => 'NY', 'postal_code' => '10001', 'address_line_1' => '2 Main'],
            'shipToDifferent' => false, 'paymentMethodSlug' => 'cod',
        ]);

        $this->actingAs($user)
            ->get("/store/orders/detail/{$order->id}")
            ->assertOk();
    }
}