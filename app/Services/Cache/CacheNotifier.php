<?php

namespace App\Services\Cache;

use App\Models\CacheNotification;
use App\Models\CacheSetting;
use Illuminate\Support\Facades\Mail;

/**
 * Records health notifications when cache thresholds are crossed and
 * optionally emails an admin list.
 */
class CacheNotifier
{
    public function notify(string $type, string $message, array $metadata = []): CacheNotification
    {
        $notification = CacheNotification::create([
            'type' => $type,
            'message' => $message,
            'metadata' => $metadata,
        ]);

        if (CacheSetting::getValue('email_alerts_enabled', '0') === '1'
            && in_array($type, ['error', 'warning'], true)) {
            $this->email($type, $message);
        }

        return $notification;
    }

    public function runChecks(array $stats): array
    {
        $notifications = [];

        $thresholdMb = (float) CacheSetting::getValue('size_threshold_mb', 80);
        $sizeMb = ($stats['total_size'] ?? 0) / 1024 / 1024;
        if ($sizeMb > $thresholdMb) {
            $notifications[] = $this->notify('warning', sprintf(
                'Cache size is %.1f MB, above the %d MB threshold.', $sizeMb, (int) $thresholdMb
            ), ['size_bytes' => $stats['total_size'] ?? 0]);
        }

        $hitRateDrop = (float) CacheSetting::getValue('hit_rate_drop_threshold', 20);
        $prev = \App\Models\CacheSnapshot::orderByDesc('captured_at')->skip(1)->take(1)->value('hit_rate');
        if ($prev !== null && isset($stats['hit_rate']) && $prev - $stats['hit_rate'] > $hitRateDrop) {
            $notifications[] = $this->notify('warning', sprintf(
                'Cache hit rate dropped from %.1f%% to %.1f%%.', $prev, $stats['hit_rate']
            ));
        }

        if (($stats['driver_status'] ?? 'ok') !== 'ok') {
            $notifications[] = $this->notify('error', 'Cache driver reported an error: ' . ($stats['driver'] ?? 'unknown'));
        }

        return $notifications;
    }

    protected function email(string $type, string $message): void
    {
        $to = CacheSetting::getValue('email_alerts_to', '');
        if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Mail::raw("[Cache] ({$type}) {$message}", function ($m) use ($to, $type) {
                $m->to($to)->subject("Cache " . ucfirst($type));
            });
        }
    }
}
