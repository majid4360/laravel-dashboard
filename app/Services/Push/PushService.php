<?php

namespace App\Services\Push;

use App\Models\PushAutomation;
use App\Models\PushNotification;
use App\Models\PushPreference;
use App\Models\PushRecipient;
use App\Models\PushSetting;
use App\Models\PushSubscriber;
use App\Services\Push\Drivers\FcmDriver;
use App\Services\Push\Drivers\OneSignalDriver;
use App\Services\Push\Drivers\SimulateDriver;
use App\Services\Push\Drivers\WebPushDriver;
use Illuminate\Support\Str;

class PushService
{
    public function driver(): mixed
    {
        return match (PushSetting::get('provider', 'webpush')) {
            'fcm' => new FcmDriver(),
            'onesignal' => new OneSignalDriver(),
            'simulate' => new SimulateDriver(),
            default => new WebPushDriver(),
        };
    }

    // --- Subscription ---
    public function subscribe(array $data, ?int $userId = null): PushSubscriber
    {
        $subscriber = PushSubscriber::updateOrCreate(
            ['endpoint' => $data['endpoint']],
            [
                'user_id' => $userId,
                'p256dh' => $data['p256dh'] ?? null,
                'auth_secret' => $data['auth_secret'] ?? null,
                'device_name' => $data['device_name'] ?? null,
                'browser' => $data['browser'] ?? null,
                'os' => $data['os'] ?? null,
                'device_type' => $data['device_type'] ?? 'unknown',
                'country' => $data['country'] ?? null,
                'language' => $data['language'] ?? null,
                'status' => 'active',
                'last_active_at' => now(),
            ]
        );

        $subscriber->preferences()->firstOrCreate(['user_id' => $userId]);

        return $subscriber;
    }

    public function unsubscribe(string $endpoint): void
    {
        PushSubscriber::where('endpoint', $endpoint)->delete();
    }

    public function touch(PushSubscriber $subscriber): void
    {
        $subscriber->update(['last_active_at' => now()]);
    }

    public function updatePreferences(PushSubscriber $subscriber, array $prefs): void
    {
        $defaults = collect(PushPreference::KEYS)->keys()->mapWithKeys(fn ($key) => [$key => true])->all();
        $subscriber->preferences()->updateOrCreate(
            ['subscriber_id' => $subscriber->id],
            array_merge($defaults, $prefs)
        );
    }

    // --- Sending ---
    public function send(PushNotification $notification, array $subscriberIds = [], bool $force = false): int
    {
        $driver = $this->driver();
        $notification->update(['status' => 'sending']);

        $query = PushSubscriber::where('status', 'active');
        if ($subscriberIds) {
            $query->whereIn('id', $subscriberIds);
        }
        $subscribers = $query->get();

        $sent = 0;
        $failed = 0;
        foreach ($subscribers as $subscriber) {
            $recipient = PushRecipient::updateOrCreate(
                ['notification_id' => $notification->id, 'subscriber_id' => $subscriber->id],
                ['user_id' => $subscriber->user_id, 'status' => 'queued']
            );

            $payload = [
                'title' => $this->renderText($notification->title),
                'body' => $this->renderText($notification->message),
                'image' => $notification->image,
                'icon' => $notification->icon,
                'badge' => $notification->badge,
                'url' => $notification->url ?? '/',
                'ttl' => $notification->ttl ?? 86400,
                'urgency' => $this->urgency($notification->priority ?? 'normal'),
                'actions' => collect($notification->action_buttons ?? [])
                    ->map(fn (array $button) => [
                        'action' => Str::slug((string) ($button['label'] ?? ''), '_'),
                        'title' => (string) ($button['label'] ?? ''),
                        'url' => (string) ($button['url'] ?? '/'),
                    ])
                    ->filter(fn (array $action) => $action['title'] !== '')
                    ->values()
                    ->all(),
                'data' => [
                    'notification_id' => $notification->id,
                    'url' => $notification->url ?? '/',
                ],
            ];

            $result = $driver->send($subscriber, $payload);

            if (!empty($result['ok'])) {
                $recipient->update(['status' => 'delivered', 'delivered_at' => now()]);
                $sent++;
            } else {
                $recipient->update(['status' => 'failed', 'error' => $result['error'] ?? 'Unknown']);
                if (!empty($result['expired'])) {
                    $subscriber->update(['status' => 'disabled']);
                }
                $failed++;
            }
        }

        $notification->update([
            'status' => 'sent',
            'sent_at' => now(),
            'stats' => ['sent' => $sent, 'failed' => $failed, 'recipients' => $subscribers->count()],
        ]);

        return $sent;
    }

    public function sendTestToSubscriber(int $subscriberId, string $title, string $message): array
    {
        $subscriber = PushSubscriber::findOrFail($subscriberId);
        $driver = $this->driver();
        return $driver->send($subscriber, [
            'title' => $title,
            'body' => $message,
            'url' => '/',
            'ttl' => 3600,
            'urgency' => 'high',
            'data' => ['test' => true],
        ]);
    }

    // --- Tracking ---
    public function recordEvent(int $notificationId, int $subscriberId, string $event): void
    {
        $recipient = PushRecipient::where('notification_id', $notificationId)
            ->where('subscriber_id', $subscriberId)
            ->first();

        if (!$recipient) {
            return;
        }

        $map = [
            'delivered' => 'delivered_at',
            'opened' => 'opened_at',
            'clicked' => 'clicked_at',
            'dismissed' => 'dismissed_at',
        ];

        if (!isset($map[$event])) {
            return;
        }

        $column = $map[$event];
        $data = ['status' => $event];
        if (!$recipient->{$column}) {
            $data[$column] = now();
        }
        $recipient->update($data);
    }

    // --- Analytics helpers ---
    public function trackStats(int $notificationId): void
    {
        $notification = PushNotification::with('recipients')->find($notificationId);
        if (!$notification) {
            return;
        }
        $total = $notification->recipients->count();
        $delivered = $notification->recipients->whereNotNull('delivered_at')->count();
        $opened = $notification->recipients->whereNotNull('opened_at')->count();
        $clicked = $notification->recipients->whereNotNull('clicked_at')->count();
        $dismissed = $notification->recipients->whereNotNull('dismissed_at')->count();

        $notification->update([
            'stats' => [
                'total' => $total,
                'delivered' => $delivered,
                'opened' => $opened,
                'clicked' => $clicked,
                'dismissed' => $dismissed,
                'open_rate' => $delivered ? round($opened / $delivered * 100, 1) : 0,
                'click_rate' => $delivered ? round($clicked / $delivered * 100, 1) : 0,
            ],
        ]);
    }

    // --- Automation ---
    public function trigger(string $event, array $data = [], ?array $subscriberIds = null): void
    {
        $automations = PushAutomation::where('event', $event)->where('is_enabled', true)->get();
        foreach ($automations as $automation) {
            $this->dispatchAutomation($automation, $data, $subscriberIds);
        }
    }

    private function dispatchAutomation(PushAutomation $automation, array $data, ?array $subscriberIds): void
    {
        if (!$this->evaluateConditions($automation, $data)) {
            return;
        }

        $title = $this->renderTemplate($automation->title, $data);
        $message = $this->renderTemplate($automation->message, $data);

        $notification = PushNotification::create([
            'template_id' => null,
            'title' => $title,
            'message' => $message,
            'image' => $automation->image ?? ($data['image'] ?? null),
            'icon' => $automation->icon,
            'badge' => $automation->badge,
            'url' => $this->renderTemplate($automation->url ?? '/', $data),
            'action_buttons' => $automation->action_buttons,
            'priority' => $automation->priority,
            'ttl' => $automation->ttl ?? 86400,
            'send_type' => 'automated',
            'target' => ['event' => $automation->event, 'data' => $data],
            'status' => 'draft',
        ]);

        // Filter by preference key if mapped
        $prefKey = $this->preferenceKeyForEvent($automation->event);
        $ids = $subscriberIds;

        if (!$ids) {
            $query = PushSubscriber::where('status', 'active');
            if ($prefKey) {
                $query->whereHas('preferences', fn ($q) => $q->where($prefKey, true));
            }
            $ids = $query->pluck('id')->all();
        }

        $this->send($notification, $ids);
    }

    private function evaluateConditions(PushAutomation $automation, array $data): bool
    {
        $conditions = $automation->conditions ?? [];
        foreach ($conditions as $condition) {
            $key = $condition['key'] ?? null;
            $operator = $condition['operator'] ?? 'eq';
            $value = $condition['value'] ?? null;
            $actual = $data[$key] ?? null;

            if ($key === null) {
                continue;
            }

            $pass = match ($operator) {
                'gt' => $actual > $value,
                'gte' => $actual >= $value,
                'lt' => $actual < $value,
                'lte' => $actual <= $value,
                'neq' => $actual != $value,
                'contains' => is_string($actual) && str_contains($actual, (string) $value),
                'in' => is_array($value) && in_array($actual, $value),
                default => $actual == $value,
            };

            if (!$pass) {
                return false;
            }
        }
        return true;
    }

    private function preferenceKeyForEvent(string $event): ?string
    {
        return match (true) {
            str_starts_with($event, 'order.') => 'order_updates',
            str_starts_with($event, 'appointment.') => 'appointment_reminders',
            str_starts_with($event, 'product.') => 'new_products',
            str_starts_with($event, 'coupon.') => 'promotions',
            str_starts_with($event, 'blog.') => 'blog_news',
            str_starts_with($event, 'cart.') => 'promotions',
            default => null,
        };
    }

    private function renderTemplate(string $template, array $data): string
    {
        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $template = str_replace('{' . $key . '}', (string) $value, $template);
            }
        }
        return $template;
    }

    private function renderText(string $text): string
    {
        return $text;
    }

    private function urgency(string $priority): string
    {
        return match ($priority) {
            'very-low' => 'very-low',
            'low' => 'low',
            'high' => 'high',
            default => 'normal',
        };
    }
}
