<?php

namespace App\SMS;

use App\Models\SmsRateLimit;

class RateLimiter
{
    /**
     * Check and increment a rate-limit window.
     * Returns true if the request is allowed.
     */
    public function attempt(string $scope, string $key, int $max, int $windowSeconds = 60): bool
    {
        $now = now();
        $windowStart = $now->copy()->subSeconds($windowSeconds);

        // Clean up old windows opportunistically.
        SmsRateLimit::where('scope', $scope)->where('key', $key)->where('window_start', '<', $windowStart)->delete();

        $record = SmsRateLimit::firstOrNew([
            'scope' => $scope,
            'key' => $key,
            'window_start' => $now->startOfMinute(),
        ]);

        if (!$record->exists) {
            $record->count = 1;
            $record->save();

            return true;
        }

        if ($record->count >= $max) {
            return false;
        }

        $record->increment('count');

        return true;
    }

    /** Get remaining requests in the current window. */
    public function remaining(string $scope, string $key, int $max): int
    {
        $record = SmsRateLimit::where('scope', $scope)
            ->where('key', $key)
            ->where('window_start', '>=', now()->startOfMinute())
            ->first();

        return max(0, $max - ($record->count ?? 0));
    }

    public function reset(string $scope, string $key): void
    {
        SmsRateLimit::where('scope', $scope)->where('key', $key)->delete();
    }
}