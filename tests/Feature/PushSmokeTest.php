<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\PushPreference;
use App\Models\PushRecipient;
use App\Models\PushSetting;
use App\Models\PushSubscriber;
use App\Services\Push\PushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function useSimulateDriver(): void
    {
        PushSetting::set('provider', 'simulate');
    }

    public function test_subscribe_and_send_flow_marks_recipient_delivered(): void
    {
        $this->useSimulateDriver();

        $service = app(PushService::class);
        $subscriber = $service->subscribe([
            'endpoint' => 'https://push.example.com/abc',
            'p256dh' => 'BEl62iUYgUivxIkv69yViEuiBIa',
            'auth_secret' => 'DGvIwraTk5UdQx9w',
            'device_type' => 'desktop',
        ]);

        $this->assertDatabaseHas('push_subscribers', ['id' => $subscriber->id, 'status' => 'active']);
        $this->assertNotNull($subscriber->token);
        $this->assertDatabaseHas('push_preferences', ['subscriber_id' => $subscriber->id]);

        $notification = PushNotification::create([
            'title' => 'Hello',
            'message' => 'World',
            'action_buttons' => [['label' => 'Open', 'url' => '/shop']],
            'priority' => 'high',
            'send_type' => 'manual',
            'status' => 'draft',
        ]);

        $count = $service->send($notification);

        $this->assertSame(1, $count);
        $notification->refresh();
        $this->assertSame('sent', $notification->status);
        $this->assertSame(['sent' => 1, 'failed' => 0, 'recipients' => 1], $notification->stats);

        $this->assertDatabaseHas('push_recipients', [
            'notification_id' => $notification->id,
            'subscriber_id' => $subscriber->id,
            'status' => 'delivered',
        ]);
    }

    public function test_event_tracking_updates_recipient_and_rolls_up_stats(): void
    {
        $this->useSimulateDriver();

        $service = app(PushService::class);
        $subscriber = $service->subscribe(['endpoint' => 'https://push.example.com/events']);
        $notification = PushNotification::create(['title' => 'T', 'message' => 'M', 'send_type' => 'manual', 'status' => 'draft']);
        $service->send($notification);

        $service->recordEvent($notification->id, $subscriber->id, 'opened');
        $service->recordEvent($notification->id, $subscriber->id, 'clicked');

        $recipient = PushRecipient::where('notification_id', $notification->id)
            ->where('subscriber_id', $subscriber->id)
            ->first();

        $this->assertNotNull($recipient->delivered_at);
        $this->assertNotNull($recipient->opened_at);
        $this->assertNotNull($recipient->clicked_at);

        $service->trackStats($notification->id);
        $notification->refresh();
        $this->assertSame(1, $notification->stats['total']);
        $this->assertSame(1, $notification->stats['delivered']);
        $this->assertSame(1, $notification->stats['clicked']);
        $this->assertEquals(100.0, $notification->stats['open_rate']);
        $this->assertEquals(100.0, $notification->stats['click_rate']);
    }

    public function test_public_subscribe_preferences_and_events_routes(): void
    {
        $this->useSimulateDriver();

        $endpoint = 'https://push.example.com/route-test';

        $response = $this->postJson('/push/subscribe', [
            'endpoint' => $endpoint,
            'p256dh' => 'key',
            'auth_secret' => 'secret',
        ]);
        $response->assertOk()->assertJson(['ok' => true]);
        $token = $response->json('token');
        $this->assertNotNull($token);

        $subscriber = PushSubscriber::where('token', $token)->first();
        $this->assertNotNull($subscriber);

        $this->postJson('/push/preferences', [
            'token' => $token,
            'promotions' => false,
            'order_updates' => false,
        ])->assertOk();

        $prefs = PushPreference::where('subscriber_id', $subscriber->id)->first();
        $this->assertFalse((bool) $prefs->promotions);
        $this->assertFalse((bool) $prefs->order_updates);
        $this->assertTrue((bool) $prefs->new_products);

        $notification = PushNotification::create(['title' => 'T', 'message' => 'M', 'send_type' => 'manual', 'status' => 'draft']);
        app(PushService::class)->send($notification);

        $this->postJson('/push/events', [
            'notification_id' => $notification->id,
            'token' => $token,
            'event' => 'clicked',
        ])->assertOk();

        $this->assertDatabaseHas('push_recipients', [
            'notification_id' => $notification->id,
            'subscriber_id' => $subscriber->id,
            'status' => 'clicked',
        ]);

        $this->postJson('/push/unsubscribe', ['endpoint' => $endpoint])->assertOk();
        $this->assertDatabaseMissing('push_subscribers', ['endpoint' => $endpoint]);
    }

    public function test_send_skips_inactive_subscribers(): void
    {
        $this->useSimulateDriver();

        $service = app(PushService::class);
        $service->subscribe(['endpoint' => 'https://push.example.com/active']);
        $disabled = $service->subscribe(['endpoint' => 'https://push.example.com/disabled']);
        $disabled->update(['status' => 'disabled']);

        $notification = PushNotification::create(['title' => 'T', 'message' => 'M', 'send_type' => 'manual', 'status' => 'draft']);
        $count = $service->send($notification);

        $this->assertSame(1, $count);
        $this->assertDatabaseMissing('push_recipients', [
            'notification_id' => $notification->id,
            'subscriber_id' => $disabled->id,
        ]);
    }
}
