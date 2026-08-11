<?php

namespace App\Livewire;

use App\Models\PaymentMethod;
use App\Models\StoreSetting;
use App\Services\Checkout\Cart;
use App\Services\Checkout\CheckoutService;
use App\Services\Checkout\PricingService;
use App\Services\Payments\PaymentService;
use Livewire\Component;

class Checkout extends Component
{
    public string $step = 'contact';

    // customer
    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';
    public string $phone = '';
    public string $national_id = '';
    public string $vat_number = '';
    public string $customer_notes = '';

    // billing
    public array $billing = [
        'country' => '', 'state' => '', 'city' => '', 'postal_code' => '',
        'address_line_1' => '', 'address_line_2' => '', 'apartment' => '',
    ];

    // shipping
    public bool $shipToDifferent = false;
    public array $shipping = [
        'receiver_name' => '', 'phone' => '', 'country' => '', 'state' => '',
        'city' => '', 'postal_code' => '', 'address' => '', 'notes' => '',
    ];

    public ?int $shippingMethodId = null;
    public string $paymentMethodSlug = '';
    public string $couponCode = '';
    public bool $acceptTerms = false;

    public array $shippingOptions = [];
    public array $totals = [];
    public ?string $couponMessage = null;
    public bool $couponApplied = false;
    public ?string $placeError = null;

    public function mount(Cart $cart): void
    {
        if ($cart->isEmpty()) {
            $this->redirectRoute('shop');
            return;
        }

        $user = auth()->user();
        if ($user) {
            $this->first_name = $user->first_name ?? '';
            $this->last_name = $user->last_name ?? '';
            $this->email = $user->email ?? '';
            $this->phone = $user->phone ?? '';

            $customer = $user->customer;
            if ($customer) {
                $this->first_name = $this->first_name ?: ($customer->first_name ?? $customer->name ?? '');
                $this->last_name = $this->last_name ?: ($customer->last_name ?? '');
                $this->email = $this->email ?: ($customer->email ?? '');
            }
        }

        $this->recompute();
    }

    public function updated(string $name, mixed $value): void
    {
        if (str_starts_with($name, 'billing.')) {
            $this->shippingMethodId = null;
            $this->recompute();
        }
    }

    public function updatedShipToDifferent(): void
    {
        if (!$this->shipToDifferent) {
            $this->shippingMethodId = null;
            $this->recompute();
        }
    }

    public function goToStep(string $step): void
    {
        if (!$this->validateStep($this->step)) {
            return;
        }
        $this->placeError = null;
        $this->step = $step;
    }

    public function next(): void
    {
        $this->goToStep(match ($this->step) {
            'contact' => 'address',
            'address' => 'shipping',
            'shipping' => 'payment',
            'payment' => 'review',
            default => 'review',
        });
    }

    public function selectShipping(int $id): void
    {
        $this->shippingMethodId = $id;
        $this->recompute();
    }

    public function selectPayment(string $slug): void
    {
        $this->paymentMethodSlug = $slug;
    }

    public function applyCoupon(): void
    {
        $this->couponCode = trim($this->couponCode);
        if (!$this->couponCode) {
            return;
        }
        $this->recompute();
        if (!$this->couponApplied) {
            $this->couponMessage = 'This coupon code is not valid.';
        } else {
            $this->couponMessage = 'Coupon applied.';
        }
    }

    public function removeCoupon(): void
    {
        $this->couponCode = '';
        $this->couponMessage = null;
        $this->recompute();
    }

    public function placeOrder(Cart $cart, CheckoutService $checkout, PaymentService $payments): mixed
    {
        $this->placeError = null;
        if (!$this->validateStep('review')) {
            return null;
        }

        try {
            $order = $checkout->place([
                'first_name' => $this->first_name,
                'last_name' => $this->last_name,
                'name' => trim($this->first_name . ' ' . $this->last_name),
                'email' => $this->email,
                'phone' => $this->phone,
                'national_id' => $this->national_id,
                'vat_number' => $this->vat_number,
                'customer_notes' => $this->customer_notes,
                'billing' => $this->billing,
                'shipping' => $this->shipping,
                'shipToDifferent' => $this->shipToDifferent,
                'shippingMethodId' => $this->shippingMethodId,
                'paymentMethodSlug' => $this->paymentMethodSlug,
                'couponCode' => $this->couponApplied ? $this->couponCode : null,
            ]);
        } catch (\RuntimeException $e) {
            $this->placeError = $e->getMessage();
            $this->recompute();
            return null;
        }

        $redirect = $payments->initiate($order);

        if ($redirect) {
            return redirect($redirect);
        }

        return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
    }

    public function render(Cart $cart, PricingService $pricing)
    {
        $lines = $cart->items();

        $paymentMethods = PaymentMethod::where('is_enabled', true)
            ->orderBy('sort_order')->get();

        $requiresTerms = StoreSetting::getValue('requires_terms', '1') === '1';

        return view('livewire.checkout', compact('lines', 'paymentMethods', 'requiresTerms'));
    }

    private function validateStep(string $step): bool
    {
        $this->resetErrorBag();

        if ($step === 'contact') {
            $this->validate([
                'first_name' => 'required|string|max:100',
                'last_name' => 'required|string|max:100',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:50',
            ]);
            if (!$this->email && !$this->phone) {
                $this->addError('email', 'Please provide an email or a phone number.');
                $this->addError('phone', 'Please provide an email or a phone number.');
                return false;
            }
            return true;
        }

        if ($step === 'address') {
            $rules = [
                'billing.country' => 'required|string|max:5',
                'billing.city' => 'required|string|max:100',
                'billing.postal_code' => 'required|string|max:20',
                'billing.address_line_1' => 'required|string|max:255',
            ];
            if ($this->shipToDifferent) {
                $rules['shipping.receiver_name'] = 'required|string|max:100';
                $rules['shipping.phone'] = 'required|string|max:50';
                $rules['shipping.country'] = 'required|string|max:5';
                $rules['shipping.city'] = 'required|string|max:100';
                $rules['shipping.postal_code'] = 'required|string|max:20';
                $rules['shipping.address'] = 'required|string|max:255';
            }
            $this->validate($rules);
            return true;
        }

        if ($step === 'shipping') {
            if (!$this->shippingMethodId) {
                $this->addError('shippingMethodId', 'Please choose a shipping method.');
                return false;
            }
            return true;
        }

        if ($step === 'payment') {
            if (!$this->paymentMethodSlug) {
                $this->addError('paymentMethodSlug', 'Please choose a payment method.');
                return false;
            }
            return true;
        }

        if ($step === 'review') {
            $this->validate([
                'first_name' => 'required|string|max:100',
                'last_name' => 'required|string|max:100',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:50',
            ]);
            if (!$this->email && !$this->phone) {
                $this->addError('email', 'Please provide an email or a phone number.');
                $this->addError('phone', 'Please provide an email or a phone number.');
                return false;
            }
            if (!$this->shippingMethodId) {
                $this->addError('shippingMethodId', 'Please choose a shipping method.');
                return false;
            }
            if (!$this->paymentMethodSlug) {
                $this->addError('paymentMethodSlug', 'Please choose a payment method.');
                return false;
            }
            $requiresTerms = StoreSetting::getValue('requires_terms', '1') === '1';
            if ($requiresTerms && !$this->acceptTerms) {
                $this->addError('acceptTerms', 'You must accept the terms to continue.');
                return false;
            }
            return true;
        }

        return true;
    }

    private function recompute(): void
    {
        $cart = app(Cart::class);
        $pricing = app(PricingService::class);
        $lines = $cart->items();

        $this->shippingOptions = $pricing->calculate($lines, [
            'country' => $this->billing['country'] ?? '',
            'state' => $this->billing['state'] ?? null,
            'city' => $this->billing['city'] ?? null,
            'postal' => $this->billing['postal_code'] ?? null,
        ])['shippingOptions'];

        $this->refreshTotals($pricing, $lines);
    }

    private function refreshTotals(PricingService $pricing, array $lines): void
    {
        $result = $pricing->calculate($lines, [
            'country' => $this->billing['country'] ?? '',
            'state' => $this->billing['state'] ?? null,
            'city' => $this->billing['city'] ?? null,
            'postal' => $this->billing['postal_code'] ?? null,
            'couponCode' => $this->couponCode ?: null,
            'shippingMethodId' => $this->shippingMethodId,
        ]);

        $this->totals = $result;
        $this->couponApplied = $result['coupon'] !== null;
        if (!$this->couponApplied) {
            $this->couponMessage = null;
        }
        $this->shippingOptions = $result['shippingOptions'];
        if ($result['shippingMethodId'] !== null) {
            $this->shippingMethodId = $result['shippingMethodId'];
        }
    }
}
