<?php

namespace App\SMS;

use App\Models\SmsCredit;
use App\Models\SmsProvider;

class CreditManager
{
    /**
     * Check and persist the balance for a provider.
     */
    public function refresh(SmsProvider $provider): array
    {
        $driver = app(SmsManager::class)->resolve($provider);
        $result = $driver->getBalance();

        $balance = $result['balance'] ?? null;
        $currency = $result['currency'] ?? 'IRR';

        $credit = SmsCredit::firstOrNew(['sms_provider_id' => $provider->id]);
        $credit->balance = $balance;
        $credit->currency = $currency;
        $credit->low_threshold = $credit->low_threshold ?? 0;
        $credit->last_response = json_encode($result['raw'] ?? $result, JSON_UNESCAPED_UNICODE);
        $credit->checked_at = now();
        $credit->save();

        return [
            'balance' => $balance,
            'currency' => $currency,
            'low' => $balance !== null && $credit->low_threshold && $balance <= $credit->low_threshold,
        ];
    }

    /** Refresh all active providers. */
    public function refreshAll(): array
    {
        $results = [];
        foreach (SmsProvider::where('is_active', true)->get() as $provider) {
            try {
                $results[$provider->id] = $this->refresh($provider);
            } catch (\Throwable $e) {
                $results[$provider->id] = ['balance' => null, 'currency' => null, 'low' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function balanceFor(SmsProvider $provider): ?float
    {
        return $provider->credit?->balance;
    }
}