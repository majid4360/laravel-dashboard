<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterPreference;
use App\Models\NewsletterSetting;
use App\Models\NewsletterSubscriber;
use App\Models\NewsletterTag;
use App\Models\User;
use Illuminate\Support\Str;

class SubscriberService
{
    /**
     * Subscribe an email address. Handles duplicates, double opt-in,
     * guest vs registered customer, and fires SubscriberSubscribed.
     */
    public function subscribe(string $email, array $data = []): NewsletterSubscriber
    {
        $email = strtolower(trim($email));

        // Re-activating a previously unsubscribed / suppressed address is
        // allowed (new subscription) — reset status.
        $subscriber = NewsletterSubscriber::withTrashed()
            ->where('email', $email)
            ->first();

        $status = (NewsletterSetting::current()->double_opt_in ?? true)
            ? NewsletterSubscriber::STATUS_PENDING
            : NewsletterSubscriber::STATUS_ACTIVE;

        if ($subscriber) {
            $subscriber->fill([
                'status' => $status,
                'first_name' => $data['first_name'] ?? $subscriber->first_name,
                'last_name' => $data['last_name'] ?? $subscriber->last_name,
                'source' => $data['source'] ?? $subscriber->source,
                'ip_address' => $data['ip_address'] ?? request()->ip(),
                'user_agent' => $data['user_agent'] ?? Str::limit(request()->userAgent() ?? '', 500),
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
                'confirmation_token' => Str::random(64),
                'confirmation_token_expires_at' => now()->addDays(7),
            ]);

            if ($data['user_id'] ?? null) {
                $subscriber->user_id = $data['user_id'];
            }

            $subscriber->save();

            if ($status === NewsletterSubscriber::STATUS_ACTIVE) {
                $subscriber->update(['confirmed_at' => now()]);
            }
        } else {
            $subscriber = NewsletterSubscriber::create([
                'email' => $email,
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'user_id' => $data['user_id'] ?? null,
                'status' => $status,
                'source' => $data['source'] ?? 'footer',
                'ip_address' => $data['ip_address'] ?? request()->ip(),
                'user_agent' => $data['user_agent'] ?? Str::limit(request()->userAgent() ?? '', 500),
                'subscribed_at' => now(),
                'confirmation_token' => Str::random(64),
                'confirmation_token_expires_at' => now()->addDays(7),
                'unsubscribe_token' => Str::random(64),
            ]);

            if ($status === NewsletterSubscriber::STATUS_ACTIVE) {
                $subscriber->update(['confirmed_at' => now()]);
            }

            $this->ensureDefaultPreferences($subscriber);
        }

        $this->ensureDefaultPreferences($subscriber);

        if (isset($data['tags']) && is_array($data['tags'])) {
            $subscriber->tagsRelation()->syncWithoutDetaching($data['tags']);
        }

        // Link to registered customer if not already linked
        if ($data['link_customer'] ?? true) {
            $user = User::where('email', $email)->first();
            if ($user && !$subscriber->user_id) {
                $subscriber->update(['user_id' => $user->id]);
            }
        }

        if ($status === NewsletterSubscriber::STATUS_ACTIVE) {
            \App\Events\SubscriberSubscribed::dispatch($subscriber);
        }

        return $subscriber;
    }

    public function confirm(string $token): ?NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::where('confirmation_token', $token)
            ->where('status', NewsletterSubscriber::STATUS_PENDING)
            ->where('confirmation_token_expires_at', '>=', now())
            ->first();

        if (!$subscriber) {
            return null;
        }

        $subscriber->update([
            'status' => NewsletterSubscriber::STATUS_ACTIVE,
            'confirmed_at' => now(),
            'confirmation_token' => null,
            'confirmation_token_expires_at' => null,
        ]);

        \App\Events\SubscriberConfirmed::dispatch($subscriber);

        return $subscriber;
    }

    public function unsubscribe(string $token): ?NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if (!$subscriber) {
            return null;
        }

        $subscriber->update([
            'status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED,
            'unsubscribed_at' => now(),
        ]);

        \App\Events\SubscriberUnsubscribed::dispatch($subscriber);

        return $subscriber;
    }

    /**
     * Update preferences without unsubscribing. `null` categories are disabled.
     */
    public function updatePreferences(NewsletterSubscriber $subscriber, array $prefs): void
    {
        foreach (NewsletterPreference::CATEGORIES as $key => $label) {
            $enabled = array_key_exists($key, $prefs) ? (bool) $prefs[$key] : false;
            NewsletterPreference::updateOrCreate(
                ['subscriber_id' => $subscriber->id, 'category' => $key],
                ['enabled' => $enabled]
            );
        }
    }

    public function ensureDefaultPreferences(NewsletterSubscriber $subscriber): void
    {
        foreach (array_keys(NewsletterPreference::CATEGORIES) as $key) {
            NewsletterPreference::firstOrCreate(
                ['subscriber_id' => $subscriber->id, 'category' => $key],
                ['enabled' => true]
            );
        }
    }

    public function addTags(NewsletterSubscriber $subscriber, array $tagIds = [], array $tagNames = []): void
    {
        if ($tagIds) {
            $subscriber->tagsRelation()->syncWithoutDetaching($tagIds);
        }
        foreach ($tagNames as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $tag = NewsletterTag::firstOrCreate(['name' => $name]);
            $subscriber->tagsRelation()->syncWithoutDetaching([$tag->id]);
        }
    }

    public function setStatus(NewsletterSubscriber $subscriber, string $status): void
    {
        $subscriber->update([
            'status' => $status,
            'subscribed_at' => $status === NewsletterSubscriber::STATUS_ACTIVE ? $subscriber->subscribed_at ?? now() : $subscriber->subscribed_at,
            'confirmed_at' => $status === NewsletterSubscriber::STATUS_ACTIVE ? now() : $subscriber->confirmed_at,
            'unsubscribed_at' => $status === NewsletterSubscriber::STATUS_UNSUBSCRIBED ? now() : $subscriber->unsubscribed_at,
        ]);
    }
}