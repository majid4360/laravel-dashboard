<?php

namespace App\Jobs;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterCampaignRecipient;
use App\Services\Newsletter\NewsletterMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public NewsletterCampaign $campaign) {}

    public function handle(): void
    {
        $campaign = $this->campaign;

        if ($campaign->status !== NewsletterCampaign::STATUS_SCHEDULED && $campaign->status !== NewsletterCampaign::STATUS_SENDING) {
            return;
        }

        $campaign->update([
            'status' => NewsletterCampaign::STATUS_SENDING,
            'started_at' => $campaign->started_at ?? now(),
        ]);

        \App\Events\CampaignStarted::dispatch($campaign);

        $recipients = NewsletterCampaignRecipient::where('campaign_id', $campaign->id)
            ->where('status', 'queued')
            ->limit(500)
            ->pluck('id');

        if ($recipients->isEmpty()) {
            $campaign->update([
                'status' => NewsletterCampaign::STATUS_SENT,
                'completed_at' => now(),
            ]);
            \App\Events\CampaignCompleted::dispatch($campaign);
            return;
        }

        foreach ($recipients as $id) {
            SendCampaignEmail::dispatch($campaign->id, $id);
        }

        // Re-queue to process next batch
        ProcessCampaign::dispatch($campaign->fresh())->delay(now()->addSeconds(5));
    }
}

class SendCampaignEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;
    public int $tries = 3;

    public function __construct(public int $campaignId, public int $recipientId) {}

    public function handle(NewsletterMailService $mailer): void
    {
        $recipient = NewsletterCampaignRecipient::with('subscriber')->find($this->recipientId);
        $campaign = NewsletterCampaign::find($this->campaignId);

        if (!$recipient || !$campaign) {
            return;
        }

        // Skip if subscriber became unsubscribed/bounced after queuing
        if (in_array($recipient->subscriber->status, ['unsubscribed', 'bounced', 'suppressed'])) {
            $recipient->update(['status' => 'suppressed']);
            $campaign->increment('failed_count');
            return;
        }

        // Rate limit ~ per minute
        if ($campaign->sent_count >= 0 && $campaign->sent_count % 60 === 0 && $campaign->sent_count > 0) {
            SendCampaignEmail::dispatch($this->campaignId, $this->recipientId)->delay(now()->addSeconds(2));
            return;
        }

        try {
            $mailer->send($campaign, $recipient);
            $recipient->update(['status' => 'delivered']);
        } catch (\Throwable $e) {
            $recipient->increment('attempts');
            $recipient->update(['error' => substr($e->getMessage(), 0, 500)]);

            if ($recipient->attempts >= 3) {
                $recipient->update(['status' => 'failed']);
                $campaign->increment('failed_count');
            } else {
                SendCampaignEmail::dispatch($this->campaignId, $this->recipientId)
                    ->delay(now()->addSeconds(5));
            }
        }
    }
}

class SendWelcomeEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $subscriberId) {}

    public function handle(): void
    {
        $subscriber = \App\Models\NewsletterSubscriber::find($this->subscriberId);
        if (!$subscriber || $subscriber->status !== 'subscribed') {
            return;
        }

        $template = \App\Models\NewsletterTemplate::where('category', 'welcome')->where('is_active', true)->first();
        if (!$template) {
            return;
        }

        $campaign = \App\Models\NewsletterCampaign::create([
            'name' => 'Welcome: ' . $subscriber->email,
            'subject' => $template->subject ?: 'Welcome to ' . config('app.name'),
            'content' => $template->content,
            'status' => NewsletterCampaign::STATUS_SENDING,
            'recipient_count' => 1,
        ]);

        $recipient = $campaign->recipients()->create([
            'subscriber_id' => $subscriber->id,
            'status' => 'queued',
        ]);

        SendCampaignEmail::dispatch($campaign->id, $recipient->id);
    }
}