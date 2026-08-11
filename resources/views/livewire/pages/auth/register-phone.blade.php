<?php

use App\Services\Auth\PhoneSignupService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $phone = '';
    public string $code = '';
    public bool $codeSent = false;
    public int $resendIn = 0;

    /**
     * Send the verification code to the phone number.
     */
    public function sendCode(PhoneSignupService $service): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
        ], attributes: [
            'phone' => 'phone number',
        ]);

        try {
            $service->sendCode($this->phone, $this->name ?: null);
        } catch (\RuntimeException $e) {
            $this->addError('phone', $e->getMessage());
            return;
        }

        $this->codeSent = true;
        $this->resendIn = 120;
    }

    /**
     * Verify the code and create + log in the customer account.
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
            $user = $service->verifyAndCreate($this->phone, $this->code, $this->name ?: null);
            $service->login($user);
        } catch (\RuntimeException $e) {
            $this->addError('code', $e->getMessage());
            return;
        }

        $this->redirect(route('shop', absolute: false), navigate: true);
    }

    /**
     * Go back to the phone entry step.
     */
    public function changePhone(): void
    {
        $this->codeSent = false;
        $this->code = '';
        $this->resetErrorBag('code');
    }
}; ?>

<div>
    @if (!$codeSent)
        <form wire:submit="sendCode">
            <!-- Name -->
            <div>
                <x-input-label for="name" :value="__('Name')" />
                <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <!-- Phone -->
            <div class="mt-4">
                <x-input-label for="phone" :value="__('Phone Number')" />
                <x-text-input wire:model="phone" id="phone" class="block mt-1 w-full" type="tel" name="phone" inputmode="numeric" required autocomplete="tel" placeholder="09xxxxxxxxx" />
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}" wire:navigate>
                    {{ __('Already registered?') }}
                </a>

                <x-primary-button class="ms-4">
                    {{ __('Send Code') }}
                </x-primary-button>
            </div>
        </form>
    @else
        <form wire:submit="verify">
            <!-- Phone (read-only, with change link) -->
            <div class="flex items-center justify-between">
                <x-input-label for="code" :value="__('Enter the code sent to') . ' ' . $phone" />
            </div>

            <!-- Code -->
            <div class="mt-4">
                <x-input-label for="code" :value="__('Verification Code')" />
                <x-text-input wire:model="code" id="code" class="block mt-1 w-full tracking-[0.3em] text-center" type="text" name="code" inputmode="numeric" maxlength="5" required autofocus />
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>

            <div class="flex items-center justify-between mt-4">
                <button type="button" wire:click="changePhone" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    {{ __('Change phone number') }}
                </button>

                <x-primary-button class="ms-4">
                    {{ __('Verify & Sign Up') }}
                </x-primary-button>
            </div>

            <div class="mt-4 text-center">
                <button type="button" wire:click="sendCode" class="text-sm text-indigo-600 hover:text-indigo-900" :disabled="$resendIn > 0">
                    {{ $resendIn > 0 ? __('Resend code in') . ' ' . $resendIn . 's' : __('Resend code') }}
                </button>
            </div>
        </form>
    @endif
</div>