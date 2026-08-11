<?php

use App\Services\Auth\PhoneSignupService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $phone = '';
    public string $code = '';
    public bool $codeSent = false;
    public int $resendIn = 0;
    public ?string $notice = null;

    /**
     * Send the verification code to the phone number for checkout login.
     * New numbers automatically create a customer account on verify.
     */
    public function sendCode(PhoneSignupService $service): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20'],
        ], attributes: [
            'phone' => 'phone number',
        ]);

        try {
            $service->sendCheckoutCode($this->phone);
        } catch (\RuntimeException $e) {
            $this->addError('phone', $e->getMessage());
            return;
        }

        $this->notice = 'A verification code has been sent to ' . $this->phone . '.';
        $this->codeSent = true;
        $this->resendIn = 120;
    }

    /**
     * Verify the code and log the customer in before proceeding to checkout.
     */
    public function verify(PhoneSignupService $service): void
    {
        $this->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'size:5'],
        ], attributes: [
            'code' => 'verification code',
        ]);

        try {
            $user = $service->verifyForCheckout($this->phone, $this->code);
            $service->login($user);
        } catch (\RuntimeException $e) {
            $this->addError('code', $e->getMessage());
            return;
        }

        $intended = session()->pull('checkout.intended');

        $this->redirect($intended ?: route('checkout', absolute: false), navigate: true);
    }

    /**
     * Go back to the phone entry step.
     */
    public function changePhone(): void
    {
        $this->codeSent = false;
        $this->code = '';
        $this->notice = null;
        $this->resetErrorBag('code');
    }
}; ?>

<div class="max-w-md mx-auto py-10">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ __('Login to Checkout') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ __('Enter your phone number to continue — we will send you a verification code.') }}
            </p>
        </div>

        @if (!$codeSent)
            <form wire:submit="sendCode">
                <!-- Phone -->
                <div>
                    <x-input-label for="phone" :value="__('Phone Number')" />
                    <x-text-input wire:model="phone" id="phone" class="block mt-1 w-full" type="tel" name="phone" inputmode="numeric" required autofocus autocomplete="tel" placeholder="09xxxxxxxxx" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <p class="text-xs text-gray-500 dark:text-gray-400 mt-3">
                    {{ __('New customers get a free account automatically after verification.') }}
                </p>

                <div class="flex items-center justify-end mt-6">
                    <x-primary-button class="ms-4">
                        {{ __('Send Code') }}
                    </x-primary-button>
                </div>
            </form>
        @else
            <form wire:submit="verify">
                @if ($notice)
                    <div class="mb-4 px-3 py-2 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-sm">
                        {{ $notice }}
                    </div>
                @endif

                <!-- Code -->
                <div>
                    <x-input-label for="code" :value="__('Verification Code')" />
                    <x-text-input wire:model="code" id="code" class="block mt-1 w-full tracking-[0.3em] text-center" type="text" name="code" inputmode="numeric" maxlength="5" required autofocus />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between mt-6">
                    <button type="button" wire:click="changePhone" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-900">
                        {{ __('Change phone number') }}
                    </button>

                    <x-primary-button class="ms-4">
                        {{ __('Verify & Continue') }}
                    </x-primary-button>
                </div>

                <div class="mt-4 text-center">
                    <button type="button" wire:click="sendCode" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300" :disabled="$resendIn > 0">
                        {{ $resendIn > 0 ? __('Resend code in') . ' ' . $resendIn . 's' : __('Resend code') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>