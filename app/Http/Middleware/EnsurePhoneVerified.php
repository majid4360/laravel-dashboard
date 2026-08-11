<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a phone-verified customer session to access the checkout.
 * Authenticated users whose phone is not verified yet are sent to the
 * shop login page to complete verification.
 */
class EnsurePhoneVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->phone && $user->phone_verified_at) {
            return $next($request);
        }

        return redirect()->route('shop.login')
            ->with('checkout.intended', $request->fullUrl());
    }
}