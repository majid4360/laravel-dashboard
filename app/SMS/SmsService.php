<?php

namespace App\SMS;

use App\Models\SmsBatch;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\SMS\Contracts\SmsDriver;
use Illuminate\Support\Str;

class SmsService
{
    public function __construct(
        protected SmsManager $manager,
        protected ShortcodeResolver $shortcodes,
        protected RateLimiter $rateLimiter,
    ) {
    }

    /**
     * Send a simple text SMS.
     *
     * @param array<string, mixed> $options
     * @param array<string, mixed> $context shortcode replacement values
     */
    public function send(string $to, string $message, array $options = []): SmsLog
    {
        $provider = $options['provider'] ?? null;

        if (!$provider instanceof SmsProvider) {
            $provider = SmsProvider::find($options['provider_id'] ?? null)
                ?? SmsProvider::where('is_active', true)->orderBy('is_default', 'desc')->orderBy('priority')->first();
        }

        if (!$provider) {
            throw new \RuntimeException('No active SMS provider configured.');
        }

        // Resolve shortcodes.
        $context = $options['context'] ?? [];
        $rendered = $this->shortcodes->resolve($message, $context);

        // Per-phone rate limiting.
        $maxPerMinute = $provider->max_per_minute ?: ($options['max_per_minute'] ?? 60);
        if (!$this->rateLimiter->attempt('phone', $to, $maxPerMinute)) {
            throw new \RuntimeException("Rate limit exceeded for {$to} ({$maxPerMinute}/minute).");
        }

        $type = $options['type'] ?? 'text';
        $template = $options['template'] ?? null;
        $driver = $this->manager->resolve($provider);

        $log = new SmsLog([
            'provider_id' => $provider->id,
            'template_id' => $template instanceof SmsTemplate ? $template->id : ($options['template_id'] ?? null),
            'batch_id' => $options['batch_id'] ?? null,
            'campaign_id' => $options['campaign_id'] ?? null,
            'to' => $to,
            'message' => $rendered,
            'status' => 'pending',
            'type' => $type,
            'request_id' => Str::uuid()->toString(),
        ]);

        try {
            $result = $driver->send($to, $rendered, $options);

            $log->status = $result->success ? ($result->status ?: 'sent') : 'failed';
            $log->message_id = $result->messageId;
            $log->cost = $result->cost;
            $log->error = $result->success ? null : $result->message;
            $log->provider_response = $result->raw;
            $log->sent_at = $result->success ? now() : null;
        } catch (\Throwable $e) {
            $log->status = 'failed';
            $log->error = $e->getMessage();
        }

        $log->save();

        // Track batch/campaign counters.
        $this->updateCounters($log);

        return $log;
    }

    /**
     * Send using a stored template (with shortcode resolution).
     */
    public function sendTemplate(SmsTemplate $template, string $to, array $variables = [], array $options = []): SmsLog
    {
        $renderedMessage = $this->renderTemplate($template, $variables);
        $options['template'] = $template;
        $options['type'] = $template->type ?? 'text';
        $options['provider_id'] = $options['provider_id'] ?? $template->provider_id;

        return $this->send($to, $renderedMessage, $options);
    }

    /**
     * Send a pattern (OTP) SMS using the driver's native pattern API.
     */
    public function sendPattern(int|string $patternId, string $to, array $variables, array $options = []): SmsLog
    {
        $provider = $options['provider'] ?? SmsProvider::find($options['provider_id'] ?? null)
            ?? SmsProvider::where('is_active', true)->orderBy('is_default', 'desc')->orderBy('priority')->first();

        if (!$provider) {
            throw new \RuntimeException('No active SMS provider configured.');
        }

        $type = $options['type'] ?? 'otp';
        $maxPerMinute = $provider->max_per_minute ?: ($options['max_per_minute'] ?? 10);
        if (!$this->rateLimiter->attempt('otp', $to, $maxPerMinute)) {
            throw new \RuntimeException("OTP rate limit exceeded for {$to}.");
        }

        $driver = $this->manager->resolve($provider);

        $log = new SmsLog([
            'provider_id' => $provider->id,
            'template_id' => $options['template_id'] ?? null,
            'batch_id' => $options['batch_id'] ?? null,
            'campaign_id' => $options['campaign_id'] ?? null,
            'to' => $to,
            'message' => json_encode($variables, JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'type' => $type,
            'request_id' => Str::uuid()->toString(),
        ]);

        try {
            $result = $driver->sendPattern((string) $patternId, $to, $variables);

            $log->status = $result->success ? ($result->status ?: 'sent') : 'failed';
            $log->message_id = $result->messageId;
            $log->cost = $result->cost;
            $log->error = $result->success ? null : $result->message;
            $log->provider_response = $result->raw;
            $log->sent_at = $result->success ? now() : null;
        } catch (\Throwable $e) {
            $log->status = 'failed';
            $log->error = $e->getMessage();
        }

        $log->save();
        $this->updateCounters($log);

        return $log;
    }

    /**
     * Send the same message to many numbers (creates a batch record).
     */
    public function sendBulk(array $recipients, string $message, array $options = []): SmsBatch
    {
        $provider = $options['provider'] ?? SmsProvider::find($options['provider_id'] ?? null)
            ?? SmsProvider::where('is_active', true)->orderBy('is_default', 'desc')->orderBy('priority')->first();

        if (!$provider) {
            throw new \RuntimeException('No active SMS provider configured.');
        }

        $batch = SmsBatch::create([
            'provider_id' => $provider->id,
            'batch_id' => Str::uuid()->toString(),
            'total' => count($recipients),
            'successful' => 0,
            'failed' => 0,
            'status' => 'processing',
            'options' => $options,
            'started_at' => now(),
        ]);

        foreach ($recipients as $recipient) {
            $to = is_array($recipient) ? ($recipient['phone'] ?? $recipient['to']) : $recipient;
            try {
                // send() already updates batch counters via updateCounters()
                $this->send($to, $message, array_merge($options, ['batch_id' => $batch->id]));
            } catch (\Throwable $e) {
                $batch->increment('failed');
                SmsLog::create([
                    'provider_id' => $provider->id,
                    'batch_id' => $batch->id,
                    'to' => $to,
                    'message' => $message,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'type' => 'bulk',
                ]);
            }
        }

        $batch->status = $batch->failed === 0 ? 'completed' : ($batch->successful === 0 ? 'failed' : 'completed_with_errors');
        $batch->finished_at = now();
        $batch->save();

        return $batch;
    }

    /**
     * Resolve a template's message with shortcode context + per-recipient variables.
     */
    public function renderTemplate(SmsTemplate $template, array $variables = [], array $context = []): string
    {
        $rendered = $this->shortcodes->resolve($template->template, $context);

        foreach ($variables as $key => $value) {
            $rendered = str_replace(
                ['%' . $key . '%', '{' . $key . '}', '@' . $key . '@'],
                (string) $value,
                $rendered
            );
        }

        return $rendered;
    }

    /**
     * Get the resolved driver (public helper).
     */
    public function driver(?SmsProvider $provider = null): SmsDriver
    {
        return $this->manager->driver($provider);
    }

    protected function updateCounters(SmsLog $log): void
    {
        if ($log->batch_id) {
            $batch = SmsBatch::find($log->batch_id);
            if ($batch) {
                if ($log->status === 'failed') {
                    $batch->increment('failed');
                } else {
                    $batch->increment('successful');
                }
            }
        }

        if ($log->campaign_id) {
            $campaign = SmsCampaign::find($log->campaign_id);
            if ($campaign) {
                $campaign->increment('sent_count');
                if ($log->status === 'failed') {
                    $campaign->increment('failed_count');
                } else {
                    $campaign->increment('successful_count');
                }
            }
        }
    }
}