<?php

namespace App\Services\Newsletter;

use App\Jobs\ProcessCampaign;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterCampaignEvent;
use App\Models\NewsletterCampaignRecipient;
use App\Models\NewsletterSetting;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\DB;

class CampaignService
{
    public function __construct(protected AudienceService $audience) {}

    /**
     * Create a campaign (draft) with an optional audience.
     */
    public function create(array $data, ?int $userId = null): NewsletterCampaign
    {
        $data['content'] = is_array($data['content'] ?? null)
            ? json_encode($data['content'])
            : ($data['content'] ?? $this->defaultContent());

        return NewsletterCampaign::create([
            'name' => $data['name'] ?? 'Untitled Campaign',
            'subject' => $data['subject'] ?? '',
            'preview_text' => $data['preview_text'] ?? null,
            'from_name' => $data['from_name'] ?? null,
            'from_email' => $data['from_email'] ?? null,
            'reply_to_email' => $data['reply_to_email'] ?? null,
            'content' => $data['content'],
            'audience' => $data['audience'] ?? null,
            'status' => $data['status'] ?? NewsletterCampaign::STATUS_DRAFT,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'timezone' => $data['timezone'] ?? config('app.timezone'),
            'user_id' => $userId,
        ]);
    }

    public function defaultContent(): string
    {
        return json_encode([
            ['type' => 'heading', 'data' => ['text' => 'Welcome to our newsletter!', 'level' => 'h2']],
            ['type' => 'paragraph', 'data' => ['text' => 'Hello {first_name}, here is the latest news from {store_name}.']],
            ['type' => 'button', 'data' => ['label' => 'Shop Now', 'url' => '{store_url}', 'color' => '#6366f1']],
        ]);
    }

    /**
     * Compute the current audience for a draft campaign.
     */
    public function computeAudience(NewsletterCampaign $campaign): int
    {
        $count = $this->audience->count($campaign->audience);
        $campaign->update(['recipient_count' => $count]);
        return $count;
    }

    /**
     * Schedule a campaign: snapshot recipients, mark scheduled.
     */
    public function schedule(NewsletterCampaign $campaign, string $scheduledAt, string $timezone = null): NewsletterCampaign
    {
        $this->snapshotRecipients($campaign);

        $campaign->update([
            'status' => NewsletterCampaign::STATUS_SCHEDULED,
            'scheduled_at' => $scheduledAt,
            'timezone' => $timezone ?: $campaign->timezone ?: config('app.timezone'),
        ]);

        return $campaign;
    }

    /**
     * Send immediately.
     */
    public function sendNow(NewsletterCampaign $campaign): NewsletterCampaign
    {
        if ($campaign->recipient_count === 0 || $campaign->recipients()->count() === 0) {
            $this->snapshotRecipients($campaign);
        }

        $campaign->update(['status' => NewsletterCampaign::STATUS_SCHEDULED]);
        ProcessCampaign::dispatch($campaign->fresh());

        return $campaign->fresh();
    }

    public function pause(NewsletterCampaign $campaign): NewsletterCampaign
    {
        $campaign->update(['status' => NewsletterCampaign::STATUS_PAUSED]);
        return $campaign;
    }

    public function resume(NewsletterCampaign $campaign): NewsletterCampaign
    {
        $campaign->update(['status' => NewsletterCampaign::STATUS_SCHEDULED]);
        ProcessCampaign::dispatch($campaign->fresh());
        return $campaign->fresh();
    }

    public function cancel(NewsletterCampaign $campaign): NewsletterCampaign
    {
        $campaign->update(['status' => NewsletterCampaign::STATUS_CANCELLED]);
        return $campaign;
    }

    /**
     * Snapshot eligible subscribers into the recipients table.
     * Preserves existing recipient records (idempotent).
     */
    public function snapshotRecipients(NewsletterCampaign $campaign): int
    {
        if ($campaign->status !== NewsletterCampaign::STATUS_DRAFT) {
            return $campaign->recipients()->count();
        }

        $subscriberIds = $this->audience->ids($campaign->audience);

        $chunks = array_chunk($subscriberIds, 500);
        foreach ($chunks as $chunk) {
            $existing = $campaign->recipients()->whereIn('subscriber_id', $chunk)->pluck('subscriber_id')->all();
            $new = array_diff($chunk, $existing);

            if (!$new) {
                continue;
            }

            $rows = array_map(fn ($id) => [
                'campaign_id' => $campaign->id,
                'subscriber_id' => $id,
                'status' => 'queued',
                'created_at' => now(),
                'updated_at' => now(),
            ], $new);

            DB::table('newsletter_campaign_recipients')->insert($rows);
        }

        $count = $campaign->recipients()->count();
        $campaign->update(['recipient_count' => $count, 'status' => NewsletterCampaign::STATUS_SCHEDULED]);

        return $count;
    }
}

class AnalyticsService
{
    public function recordOpen(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber, array $meta = []): void
    {
        $recipient = $campaign->recipients()->where('subscriber_id', $subscriber->id)->first();

        NewsletterCampaignEvent::firstOrCreate(
            [
                'campaign_id' => $campaign->id,
                'subscriber_id' => $subscriber->id,
                'type' => 'opened',
            ],
            [
                'recipient_id' => $recipient?->id,
                'user_agent' => $meta['user_agent'] ?? null,
                'ip_address' => $meta['ip_address'] ?? null,
                'occurred_at' => now(),
            ]
        );

        if ($recipient && !$recipient->opened_at) {
            $recipient->update(['status' => 'opened', 'opened_at' => now()]);
        }

        $subscriber->update(['last_email_opened_at' => now()]);
        // Set opened_count to distinct openers (not raw events)
        $campaign->update(['opened_count' => $campaign->events()->where('type', 'opened')->distinct('subscriber_id')->count('subscriber_id')]);
    }

    public function recordClick(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber, string $url, array $meta = []): void
    {
        $recipient = $campaign->recipients()->where('subscriber_id', $subscriber->id)->first();

        NewsletterCampaignEvent::create([
            'campaign_id' => $campaign->id,
            'recipient_id' => $recipient?->id,
            'subscriber_id' => $subscriber->id,
            'type' => 'clicked',
            'url' => $url,
            'user_agent' => $meta['user_agent'] ?? null,
            'ip_address' => $meta['ip_address'] ?? null,
            'occurred_at' => now(),
        ]);

        if ($recipient && !$recipient->opened_at) {
            $recipient->update(['status' => 'clicked', 'opened_at' => now()]);
        } elseif ($recipient) {
            $recipient->update(['status' => 'clicked']);
        }

        $subscriber->update(['last_link_clicked_at' => now()]);
        $campaign->update(['clicked_count' => $campaign->events()->where('type', 'clicked')->distinct('subscriber_id')->count('subscriber_id')]);

        // Don't follow tracking-redirect target into a redirect loop
        if (!str_starts_with($url, url('/newsletter/track/'))) {
            redirect()->away($url)->send();
            return;
        }
    }

    public function recordUnsubscribe(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber): void
    {
        NewsletterCampaignEvent::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $subscriber->id,
            'type' => 'unsubscribed',
            'occurred_at' => now(),
        ]);

        $campaign->increment('unsubscribed_count');
        $campaign->update([
            'unsubscribed_count' => $campaign->events()->where('type', 'unsubscribed')->distinct('subscriber_id')->count('subscriber_id'),
        ]);
    }

    public function recordBounce(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber, string $reason = null): void
    {
        NewsletterCampaignEvent::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $subscriber->id,
            'type' => 'bounced',
            'url' => $reason,
            'occurred_at' => now(),
        ]);

        $subscriber->update(['status' => NewsletterSubscriber::STATUS_BOUNCED]);
        $campaign->increment('bounced_count');
    }

    public function dashboardOverview(): array
    {
        $settings = NewsletterSetting::current();

        $total = NewsletterSubscriber::count();
        $subscribed = NewsletterSubscriber::where('status', 'subscribed')->count();
        $pending = NewsletterSubscriber::where('status', 'pending')->count();
        $unsubscribed = NewsletterSubscriber::where('status', 'unsubscribed')->count();
        $bounced = NewsletterSubscriber::where('status', 'bounced')->count();

        $newThisMonth = NewsletterSubscriber::where('subscribed_at', '>=', now()->startOfMonth())->count();
        $unsubThisMonth = NewsletterSubscriber::where('unsubscribed_at', '>=', now()->startOfMonth())->count();

        $campaigns = NewsletterCampaign::count();
        $sentCampaigns = NewsletterCampaign::whereIn('status', [NewsletterCampaign::STATUS_SENT, NewsletterCampaign::STATUS_SENDING])->count();
        $scheduled = NewsletterCampaign::where('status', NewsletterCampaign::STATUS_SCHEDULED)->count();
        $drafts = NewsletterCampaign::where('status', NewsletterCampaign::STATUS_DRAFT)->count();

        $totalSent = NewsletterCampaignRecipient::whereIn('status', ['delivered', 'opened', 'clicked'])->count();
        $avgOpenRate = NewsletterCampaign::where('recipient_count', '>', 0)->get()
            ->avg(fn ($c) => $c->open_rate);
        $avgClickRate = NewsletterCampaign::where('recipient_count', '>', 0)->get()
            ->avg(fn ($c) => $c->click_rate);

        $recentCampaigns = NewsletterCampaign::latest()->take(5)->get();

        return compact(
            'total', 'subscribed', 'pending', 'unsubscribed', 'bounced',
            'newThisMonth', 'unsubThisMonth',
            'campaigns', 'sentCampaigns', 'scheduled', 'drafts',
            'totalSent', 'avgOpenRate', 'avgClickRate', 'recentCampaigns', 'settings'
        );
    }
}