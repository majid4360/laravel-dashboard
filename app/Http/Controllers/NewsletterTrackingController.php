<?php

namespace App\Http\Controllers;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Services\Newsletter\AnalyticsService;
use App\Services\Newsletter\SubscriberService;
use Illuminate\Http\Request;

class NewsletterTrackingController extends Controller
{
    /**
     * 1x1 transparent tracking pixel — records an open.
     */
    public function open(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber, Request $request)
    {
        if ((bool) \App\Models\NewsletterSetting::current()->track_opens) {
            app(AnalyticsService::class)->recordOpen($campaign, $subscriber, [
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
            ]);
        }

        $pixel = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        return response($pixel, 200, [
            'Content-Type' => 'image/gif',
            'Content-Length' => strlen($pixel),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Click tracking — records the click then redirects to the target URL.
     */
    public function click(int $campaignId, int $subscriberId, Request $request)
    {
        $campaign = NewsletterCampaign::find($campaignId);
        $subscriber = NewsletterSubscriber::find($subscriberId);
        $url = $request->query('url');

        if (!$campaign || !$subscriber || !$url) {
            return redirect()->to('/');
        }

        // Only allow http(s) URLs to prevent protocol-scheme abuse.
        if (!preg_match('#^https?://#i', $url)) {
            return redirect()->to('/');
        }

        if ((bool) \App\Models\NewsletterSetting::current()->track_clicks) {
            $recipient = $campaign->recipients()->where('subscriber_id', $subscriber->id)->first();
            if ($recipient && $recipient->status === 'queued') {
                $recipient->update(['status' => 'delivered', 'sent_at' => now()]);
            }
            app(AnalyticsService::class)->recordClick($campaign, $subscriber, $url, [
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()->away($url);
    }

    /**
     * Webhook receiver for bounce/complaint notifications from providers
     * (e.g. SES, Mailgun, Postmark). Expects a JSON payload.
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();

        $email = $payload['email']
            ?? $payload['recipient']
            ?? ($payload['event-data']['recipient'] ?? null);

        $event = strtolower(
            $payload['event']
            ?? $payload['eventType']
            ?? ($payload['event-data']['event'] ?? 'unknown')
        );

        $campaignId = $payload['campaign_id']
            ?? ($payload['metadata']['campaign_id'] ?? null);

        if ($email) {
            $subscriber = NewsletterSubscriber::where('email', strtolower($email))->first();
            if ($subscriber) {
                $campaign = $campaignId ? NewsletterCampaign::find($campaignId) : null;

                if (in_array($event, ['bounce', 'bounced', 'hard_bounce', 'permanent_fail', 'failed'])) {
                    $subscriber->update(['status' => NewsletterSubscriber::STATUS_BOUNCED]);
                    if ($campaign) {
                        app(AnalyticsService::class)->recordBounce($campaign, $subscriber, $payload['reason'] ?? null);
                    }
                } elseif (in_array($event, ['complaint', 'complained'])) {
                    $subscriber->update(['status' => NewsletterSubscriber::STATUS_SUPPRESSED]);
                }
            }
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Double opt-in confirmation.
     */
    public function confirm(string $token, SubscriberService $service)
    {
        $subscriber = $service->confirm($token);

        if (!$subscriber) {
            abort(404, 'Invalid or expired confirmation link.');
        }

        return view('newsletter.confirmed', compact('subscriber'));
    }
}