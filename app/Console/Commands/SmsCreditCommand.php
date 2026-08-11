<?php

namespace App\Console\Commands;

use App\SMS\CreditManager;
use Illuminate\Console\Command;

class SmsCreditCommand extends Command
{
    protected $signature = 'sms:credit {--provider= : Provider ID, or all active if omitted}';

    protected $description = 'Check SMS provider credit balance';

    public function handle(CreditManager $credits): int
    {
        $providerId = $this->option('provider');

        if ($providerId) {
            $provider = \App\Models\SmsProvider::find($providerId);
            if (!$provider) {
                $this->error("Provider [{$providerId}] not found.");
                return self::FAILURE;
            }
            $results = [$provider->id => $this->refreshOne($credits, $provider)];
        } else {
            $results = $credits->refreshAll();
        }

        foreach ($results as $id => $result) {
            $error = $result['error'] ?? null;
            if ($error) {
                $this->error("Provider #{$id}: ERROR {$error}");
            } else {
                $low = $result['low'] ? ' (LOW!)' : '';
                $this->info("Provider #{$id}: balance {$result['balance']} {$result['currency']}{$low}");
            }
        }

        return self::SUCCESS;
    }

    protected function refreshOne(CreditManager $credits, \App\Models\SmsProvider $provider): array
    {
        try {
            return $credits->refresh($provider);
        } catch (\Throwable $e) {
            return ['balance' => null, 'currency' => null, 'low' => false, 'error' => $e->getMessage()];
        }
    }
}