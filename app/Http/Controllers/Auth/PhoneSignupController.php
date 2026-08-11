<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PhoneSignupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PhoneSignupController extends Controller
{
    public function __construct(protected PhoneSignupService $service)
    {
    }

    /**
     * Send a verification code to the given phone number.
     */
    public function sendCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->sendCode($validated['phone'], $validated['name'] ?? null);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['phone' => $e->getMessage()]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Verification code sent to your phone.',
        ]);
    }

    /**
     * Verify the OTP and create + log in the customer user.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'max:10'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $user = $this->service->verifyAndCreate(
                $validated['phone'],
                $validated['code'],
                $validated['name'] ?? null,
            );

            $this->service->login($user);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Your account has been created.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
            ],
            'redirect' => route('shop', absolute: false),
        ]);
    }
}