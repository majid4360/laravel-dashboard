<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\SmsOtp;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneSignupTest extends TestCase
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

    public function test_register_phone_page_renders(): void
    {
        $this->get(route('register.phone'))->assertOk();
    }

    public function test_send_code_creates_otp_and_logs_sms(): void
    {
        SmsTemplate::create([
            'name' => 'Phone Verification',
            'type' => 'otp',
            'template' => '{site_name}: your signup verification code is {otp}. It expires in 5 minutes.',
            'variables' => ['site_name', 'otp'],
            'description' => 'Sent when a customer registers with their phone number.',
            'is_active' => true,
            'provider_id' => SmsProvider::where('slug', 'logger')->value('id'),
        ]);

        $response = $this->postJson(route('register.phone.send-code'), [
            'phone' => '09121234567',
            'name' => 'Ali',
        ]);

        $response->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('sms_otps', [
            'phone' => '09121234567',
            'purpose' => 'register',
            'verified_at' => null,
        ]);

        $otp = SmsOtp::where('phone', '09121234567')->where('purpose', 'register')->first();
        $this->assertSame(5, $otp->max_attempts);
        $this->assertTrue($otp->expires_at->isFuture());

        // SMS was logged via the logger provider — message contains the OTP
        $log = \App\Models\SmsLog::where('to', '09121234567')->where('type', 'otp')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString($otp->code, (string) $log->message);
    }

    public function test_verify_creates_user_customer_and_logs_in(): void
    {
        $this->createCustomerRole();

        $service = app(\App\Services\Auth\PhoneSignupService::class);
        $service->sendCode('09121234567', 'Ali');

        $otp = SmsOtp::where('phone', '09121234567')->where('purpose', 'register')->first();

        $response = $this->postJson(route('register.phone.verify'), [
            'phone' => '09121234567',
            'code' => $otp->code,
            'name' => 'Ali',
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'user' => ['name' => 'Ali', 'phone' => '09121234567'],
            ]);

        // User created with customer role + verified phone
        $user = User::where('phone', '09121234567')->first();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user->role->slug);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertStringEndsWith('@phone.local', (string) $user->email);

        // Linked customer record
        $customer = Customer::where('phone', '09121234567')->first();
        $this->assertNotNull($customer);
        $this->assertSame($user->id, $customer->user_id);

        // OTP marked verified
        $this->assertNotNull($otp->fresh()->verified_at);

        // Logged in + redirected to shop
        $this->assertAuthenticatedAs($user);
        $this->assertSame('/shop', $response->json('redirect'));
    }

    public function test_wrong_code_increments_attempts_and_fails(): void
    {
        $this->createCustomerRole();

        $service = app(\App\Services\Auth\PhoneSignupService::class);
        $service->sendCode('09121234567', 'Ali');

        $otp = SmsOtp::where('phone', '09121234567')->where('purpose', 'register')->first();
        $wrong = $otp->code === '12345' ? '54321' : '12345';

        $response = $this->postJson(route('register.phone.verify'), [
            'phone' => '09121234567',
            'code' => $wrong,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertSame(1, $otp->fresh()->attempts);
        $this->assertNull(User::where('phone', '09121234567')->first());
    }

    public function test_exhausted_attempts_require_new_code(): void
    {
        $this->createCustomerRole();

        $service = app(\App\Services\Auth\PhoneSignupService::class);
        $service->sendCode('09121234567', 'Ali');

        $otp = SmsOtp::where('phone', '09121234567')->where('purpose', 'register')->first();
        $wrong = $otp->code === '12345' ? '54321' : '12345';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('register.phone.verify'), [
                'phone' => '09121234567',
                'code' => $wrong,
            ])->assertUnprocessable();
        }

        $otp->refresh();
        $this->assertSame(5, $otp->attempts);
        $this->assertNull(User::where('phone', '09121234567')->first());
    }

    public function test_already_registered_phone_is_rejected(): void
    {
        $this->createCustomerRole();

        // existing user already owns this phone
        User::create([
            'name' => 'Existing',
            'email' => 'existing@example.com',
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'password' => bcrypt('password'),
            'role_id' => Role::where('slug', 'customer')->value('id'),
        ]);

        $response = $this->postJson(route('register.phone.send-code'), [
            'phone' => '09121234567',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertDatabaseMissing('sms_otps', ['phone' => '09121234567']);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $response = $this->postJson(route('register.phone.send-code'), [
            'phone' => '123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }
}