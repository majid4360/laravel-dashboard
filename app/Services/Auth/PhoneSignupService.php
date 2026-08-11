<?php

namespace App\Services\Auth;

use App\Models\Customer;
use App\Models\Role;
use App\Models\SmsOtp;
use App\Models\SmsTemplate;
use App\Models\User;
use App\SMS\SmsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Phone-first authentication: sends an OTP for signup ("register") or for the
 * shop checkout login ("checkout"). For checkout, an existing phone simply
 * logs the customer in; a new phone creates the User (role: customer) and a
 * linked Customer record.
 */
class PhoneSignupService
{
    public const PURPOSE = 'register';
    public const PURPOSE_CHECKOUT = 'checkout';

    public function __construct(protected SmsService $sms)
    {
    }

    /**
     * Send a signup OTP (register purpose). Rejects already-registered phones.
     *
     * @throws RuntimeException
     */
    public function sendCode(string $phone, ?string $name = null): void
    {
        $this->sendOtp($phone, self::PURPOSE);
    }

    /**
     * Send an OTP for the shop checkout login. Works for both existing
     * customers (login) and new customers (auto-signup).
     *
     * @throws RuntimeException
     */
    public function sendCheckoutCode(string $phone): void
    {
        $this->sendOtp($phone, self::PURPOSE_CHECKOUT);
    }

    /**
     * Verify a signup OTP and create the customer user.
     *
     * @return User
     *
     * @throws RuntimeException
     */
    public function verifyAndCreate(string $phone, string $code, ?string $name = null): User
    {
        return $this->verifyOtp($phone, $code, self::PURPOSE, $name, allowExisting: false);
    }

    /**
     * Verify a checkout OTP and return (and mark verified-login) the user.
     * - Existing phone → returns the registered user (login).
     * - New phone → creates the user + linked customer (auto-signup).
     *
     * @return User
     *
     * @throws RuntimeException
     */
    public function verifyForCheckout(string $phone, string $code, ?string $name = null): User
    {
        return $this->verifyOtp($phone, $code, self::PURPOSE_CHECKOUT, $name, allowExisting: true);
    }

    public function login(User $user): void
    {
        Auth::login($user);
        session()->regenerate();
    }

    public function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone);
        $phone = ltrim((string) $phone, '0');
        $phone = preg_replace('/^98/', '', $phone) ?? $phone;

        if (strlen($phone) !== 10) {
            throw new RuntimeException('Please enter a valid phone number.');
        }

        return '0'.$phone;
    }

    protected function sendOtp(string $phone, string $purpose): void
    {
        $phone = $this->normalizePhone($phone);

        if ($purpose === self::PURPOSE && User::where('phone', $phone)->exists()) {
            throw new RuntimeException('This phone number is already registered. Please log in instead.');
        }

        // Invalidate any previous unverified OTPs for this phone + purpose.
        SmsOtp::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        $code = (string) random_int(10000, 99999);
        $existing = User::where('phone', $phone)->first();

        SmsOtp::create([
            'phone' => $phone,
            'code' => $code,
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'max_attempts' => 5,
            'user_id' => $existing?->id,
            'ip_address' => request()->ip(),
        ]);

        $template = SmsTemplate::where('name', 'Phone Verification')->where('is_active', true)->first();

        if ($template) {
            $this->sms->sendTemplate(
                $template,
                $phone,
                [
                    'site_name' => config('app.name', 'Store'),
                    'otp' => $code,
                ],
                ['context' => ['site_name' => config('app.name', 'Store')]]
            );
        } else {
            // Fallback: plain text message so the flow still works without a template.
            $label = $purpose === self::PURPOSE ? 'signup' : 'login';
            $this->sms->send(
                $phone,
                sprintf('%s: your %s verification code is %s. It expires in 5 minutes.', config('app.name', 'Store'), $label, $code)
            );
        }
    }

    /**
     * @throws RuntimeException
     */
    protected function verifyOtp(string $phone, string $code, string $purpose, ?string $name = null, bool $allowExisting = false): User
    {
        $phone = $this->normalizePhone($phone);

        if (!$allowExisting && User::where('phone', $phone)->exists()) {
            throw new RuntimeException('This phone number is already registered.');
        }

        $otp = SmsOtp::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (!$otp) {
            throw new RuntimeException('No verification code was sent. Please request a new one.');
        }

        if (!$otp->isValid()) {
            throw new RuntimeException('This verification code has expired. Please request a new one.');
        }

        if (!hash_equals((string) $otp->code, $code)) {
            $otp->increment('attempts');
            $attemptsLeft = max(0, $otp->max_attempts - $otp->attempts);
            if ($attemptsLeft <= 0) {
                throw new RuntimeException('Too many incorrect attempts. Please request a new code.');
            }
            throw new RuntimeException("The verification code is incorrect. {$attemptsLeft} attempts left.");
        }

        $otp->update(['verified_at' => now()]);

        $user = User::where('phone', $phone)->first();

        if ($user) {
            // Existing customer → login flow (checkout purpose), keep the phone verified.
            if (!$user->phone_verified_at) {
                $user->update(['phone_verified_at' => now()]);
            }
            if (trim((string) $name) !== '') {
                $user->update(['name' => trim((string) $name)]);
            }

            return $user;
        }

        // New customer → create the user + linked customer record.
        $role = Role::where('slug', 'customer')->first()
            ?? Role::create([
                'name' => 'Customer',
                'slug' => 'customer',
                'description' => 'Regular customer with limited access',
                'is_super_admin' => false,
            ]);

        $displayName = trim((string) $name) !== '' ? $name : 'Customer';

        $user = User::create([
            'name' => $displayName,
            'email' => $this->placeholderEmail($phone),
            'phone' => $phone,
            'phone_verified_at' => now(),
            'password' => Hash::make(Str::random(32)),
            'role_id' => $role->id,
        ]);

        $customer = Customer::updateOrCreate(
            ['phone' => $phone],
            [
                'user_id' => $user->id,
                'name' => $displayName,
                'phone' => $phone,
                'email' => null,
            ]
        );

        $user->setRelation('customer', $customer);
        $user->logActivity('account_created', 'Customer account created via phone signup');

        return $user;
    }

    protected function placeholderEmail(string $phone): string
    {
        return 'phone-'.Str::slug($phone).'-'.Str::lower(Str::random(6)).'@phone.local';
    }
}