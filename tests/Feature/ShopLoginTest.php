<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\SmsOtp;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Auth\PhoneSignupService;
use App\Services\Checkout\Cart;
use App\Services\Checkout\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ShopLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Active logger provider so SmsService can send without a real gateway.
        SmsProvider::create([
            'slug' => 'logger',
            'name' => 'Logger (Test)',
            'driver' => 'logger',
            'sender' => 'test-sender',
            'config' => ['channel' => 'stack'],
            'is_active' => true,
            'is_default' => true,
            'priority' => 0,
            'max_per_minute' => 1000,
        ]);
    }

    private function createCustomerRole(): Role
    {
        return Role::create([
            'name' => 'Customer',
            'slug' => 'customer',
            'description' => 'Regular customer with limited access',
            'is_super_admin' => false,
        ]);
    }

    private function createPhoneVerificationTemplate(): void
    {
        SmsTemplate::create([
            'name' => 'Phone Verification',
            'type' => 'otp',
            'template' => '{site_name}: your login verification code is {otp}. It expires in 5 minutes.',
            'variables' => ['site_name', 'otp'],
            'description' => 'Sent when a customer verifies their phone at checkout.',
            'is_active' => true,
            'provider_id' => SmsProvider::where('slug', 'logger')->value('id'),
        ]);
    }

    private function assertOtpLogged(string $phone): string
    {
        $otp = SmsOtp::where('phone', $this->normalize($phone))
            ->where('purpose', PhoneSignupService::PURPOSE_CHECKOUT)
            ->latest('id')
            ->firstOrFail();

        return (string) $otp->code;
    }

    private function normalize(string $phone): string
    {
        return app(PhoneSignupService::class)->normalizePhone($phone);
    }

    public function test_shop_login_page_renders(): void
    {
        $this->get(route('shop.login'))->assertOk();
    }

    public function test_guest_is_redirected_from_checkout_to_shop_login(): void
    {
        $this->get(route('checkout'))
            ->assertRedirect(route('shop.login'));

        $this->assertTrue(session()->has('checkout.intended'));
    }

    public function test_send_checkout_code_creates_otp_and_logs_sms(): void
    {
        $this->createPhoneVerificationTemplate();

        $this->get(route('shop.login'))->assertOk();

        app(PhoneSignupService::class)->sendCheckoutCode('09121234567');

        $code = $this->assertOtpLogged('09121234567');
        $this->assertMatchesRegularExpression('/^\d{5}$/', $code);
    }

    public function test_checkout_login_for_existing_user(): void
    {
        $this->createCustomerRole();
        $role = Role::where('slug', 'customer')->first();

        $user = User::factory()->create([
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'role_id' => $role->id,
        ]);

        Customer::create([
            'user_id' => $user->id,
            'name' => 'Sara',
            'phone' => '09121234567',
            'email' => null,
        ]);

        app(PhoneSignupService::class)->sendCheckoutCode('09121234567');
        $code = $this->assertOtpLogged('09121234567');

        Volt::test('pages.shop-login')
            ->set('phone', '09121234567')
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(route('checkout'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_checkout_login_creates_new_account_and_links_customer(): void
    {
        $this->createCustomerRole();
        $this->createPhoneVerificationTemplate();

        app(PhoneSignupService::class)->sendCheckoutCode('09129876543');
        $code = $this->assertOtpLogged('09129876543');

        Volt::test('pages.shop-login')
            ->set('phone', '09129876543')
            ->set('code', $code)
            ->call('verify')
            ->assertRedirect(route('checkout'));

        $user = User::where('phone', '09129876543')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue($user->customer()->exists());
        $this->assertEquals($user->id, $user->customer->user_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_checkout_login_with_wrong_code_shows_error(): void
    {
        $this->createCustomerRole();
        $this->createPhoneVerificationTemplate();

        app(PhoneSignupService::class)->sendCheckoutCode('09121234567');
        $code = $this->assertOtpLogged('09121234567');

        Volt::test('pages.shop-login')
            ->set('phone', '09121234567')
            ->set('code', '00000')
            ->call('verify')
            ->assertHasErrors('code');

        $this->assertGuest();
    }

    public function test_phone_verified_user_can_access_checkout(): void
    {
        $this->createCustomerRole();
        $role = Role::where('slug', 'customer')->first();

        $user = User::factory()->create([
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'role_id' => $role->id,
        ]);

        Customer::create([
            'user_id' => $user->id,
            'name' => 'Sara',
            'phone' => '09121234567',
        ]);

        $this->actingAs($user);

        // Seed a cart so the Checkout component renders instead of redirecting to /shop.
        $product = \App\Models\Product::factory()->create([
            'stock_qty' => 5,
            'reserved_stock' => 0,
            'manage_stock' => true,
            'sold_count' => 0,
        ]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 20.00,
            'sale_price' => null,
            'tax_status' => 'taxable',
            'manage_stock' => true,
            'stock_quantity' => 5,
        ]);
        app(Cart::class)->add((string) $product->id, 1);

        $this->get(route('checkout'))->assertOk();
    }

    public function test_phone_unverified_user_is_redirected_from_checkout(): void
    {
        $this->createCustomerRole();
        $role = Role::where('slug', 'customer')->first();

        $user = User::factory()->create([
            'phone' => '09121234567',
            'role_id' => $role->id,
        ]);

        $this->actingAs($user);
        $this->get(route('checkout'))
            ->assertRedirect(route('shop.login'));
    }

    public function test_place_order_uses_authenticated_customer_record(): void
    {
        $this->createCustomerRole();
        $role = Role::where('slug', 'customer')->first();

        $user = User::factory()->create([
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'role_id' => $role->id,
        ]);

        $customer = Customer::create([
            'user_id' => $user->id,
            'name' => 'Sara',
            'phone' => '09121234567',
            'email' => null,
        ]);

        // Seed a purchasable product + payment method.
        $product = \App\Models\Product::factory()->create([
            'stock_qty' => 5,
            'reserved_stock' => 0,
            'manage_stock' => true,
            'sold_count' => 0,
        ]);
        $product->meta()->updateOrCreate([], [
            'regular_price' => 20.00,
            'sale_price' => null,
            'tax_status' => 'taxable',
            'manage_stock' => true,
            'stock_quantity' => 5,
        ]);

        $zone = \App\Models\ShippingZone::create(['name' => 'Default', 'is_active' => true]);
        \App\Models\ShippingMethod::create(['shipping_zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat_rate', 'cost' => 5.00, 'is_active' => true]);
        \App\Models\PaymentMethod::where('slug', 'cod')->update(['is_enabled' => true]);

        $this->actingAs($user);

        app(Cart::class)->add((string) $product->id, 1);

        $order = app(CheckoutService::class)->place([
            'first_name' => 'Sara', 'last_name' => 'Smith',
            'name' => 'Sara Smith', 'phone' => '09121234567', 'email' => 'sara@example.com',
            'billing' => ['country' => 'US', 'state' => 'CA', 'city' => 'LA', 'postal_code' => '90001', 'address_line_1' => '1 Main St'],
            'shipToDifferent' => false,
            'paymentMethodSlug' => 'cod',
            'shippingMethodId' => null,
        ]);

        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertEquals($customer->id, $order->customer->id);
    }
}