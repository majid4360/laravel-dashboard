<?php

use App\Http\Controllers\Auth\PhoneSignupController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Checkout login (phone + OTP). Must be reachable by guests AND by
// authenticated users whose phone has not been verified yet — the
// EnsurePhoneVerified middleware sends both groups here.
Volt::route('checkout/login', 'pages.shop-login')
    ->name('shop.login')
    ->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Volt::route('register', 'pages.auth.register')
        ->name('register');

    Volt::route('register-phone', 'pages.auth.register-phone')
        ->name('register.phone');

    Route::post('register/phone/send-code', [PhoneSignupController::class, 'sendCode'])
        ->middleware('throttle:5,1')
        ->name('register.phone.send-code');

    Route::post('register/phone/verify', [PhoneSignupController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('register.phone.verify');

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');

    Route::post('logout', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    })->name('logout');
});
