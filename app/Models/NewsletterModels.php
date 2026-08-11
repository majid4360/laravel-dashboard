<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsletterSubscriber extends Model
{
    public const STATUS_ACTIVE = 'subscribed';
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';
    public const STATUS_PENDING = 'pending';
    public const STATUS_BOUNCED = 'bounced';
    public const STATUS_SUPPRESSED = 'suppressed';

    protected $fillable = [
        'email', 'first_name', 'last_name', 'user_id', 'status',
        'subscribed_at', 'confirmed_at', 'unsubscribed_at', 'source',
        'ip_address', 'user_agent', 'tags', 'notes',
        'last_email_sent_at', 'last_email_opened_at', 'last_link_clicked_at',
        'confirmation_token', 'confirmation_token_expires_at', 'unsubscribe_token',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'subscribed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'last_email_sent_at' => 'datetime',
            'last_email_opened_at' => 'datetime',
            'last_link_clicked_at' => 'datetime',
            'confirmation_token_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tagsRelation(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterTag::class, 'newsletter_subscriber_tag', 'subscriber_id', 'tag_id');
    }

    public function preferences(): HasMany
    {
        return $this->hasMany(NewsletterPreference::class, 'subscriber_id');
    }

    public function campaignRecipients(): HasMany
    {
        return $this->hasMany(NewsletterCampaignRecipient::class, 'subscriber_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name) ?: $this->email;
    }

    public function scopeActive($q)
    {
        return $q->where('status', self::STATUS_ACTIVE);
    }
}

class NewsletterTag extends Model
{
    protected $fillable = ['name', 'color'];

    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterSubscriber::class, 'newsletter_subscriber_tag', 'tag_id', 'subscriber_id');
    }
}

class NewsletterPreference extends Model
{
    public const CATEGORIES = [
        'new_products' => 'New Products',
        'promotions' => 'Promotions',
        'discounts' => 'Discounts',
        'blog' => 'Blog / News',
        'recommendations' => 'Product Recommendations',
        'special_offers' => 'Special Offers',
    ];

    protected $fillable = ['subscriber_id', 'category', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class);
    }
}

class NewsletterCampaign extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'name', 'subject', 'preview_text', 'from_name', 'from_email', 'reply_to_email',
        'content', 'audience', 'status', 'scheduled_at', 'timezone', 'recipient_count',
        'sent_count', 'delivered_count', 'opened_count', 'clicked_count', 'bounced_count',
        'unsubscribed_count', 'failed_count', 'started_at', 'completed_at', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'audience' => 'array',
            'scheduled_at' => 'datetime',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(NewsletterCampaignRecipient::class, 'campaign_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(NewsletterCampaignEvent::class, 'campaign_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getOpenRateAttribute(): float
    {
        return $this->recipient_count ? round($this->opened_count / $this->recipient_count * 100, 2) : 0;
    }

    public function getClickRateAttribute(): float
    {
        return $this->recipient_count ? round($this->clicked_count / $this->recipient_count * 100, 2) : 0;
    }

    public function getBounceRateAttribute(): float
    {
        return $this->recipient_count ? round($this->bounced_count / $this->recipient_count * 100, 2) : 0;
    }

    public function getUnsubscribeRateAttribute(): float
    {
        return $this->recipient_count ? round($this->unsubscribed_count / $this->recipient_count * 100, 2) : 0;
    }
}

class NewsletterCampaignRecipient extends Model
{
    protected $fillable = [
        'campaign_id', 'subscriber_id', 'status', 'message_id', 'attempts',
        'error', 'sent_at', 'opened_at', 'clicked_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NewsletterCampaign::class, 'campaign_id');
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class, 'subscriber_id');
    }
}

class NewsletterCampaignEvent extends Model
{
    protected $fillable = [
        'campaign_id', 'recipient_id', 'subscriber_id', 'type',
        'url', 'user_agent', 'ip_address', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NewsletterCampaign::class, 'campaign_id');
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class, 'subscriber_id');
    }
}

class NewsletterTemplate extends Model
{
    protected $fillable = ['name', 'subject', 'content', 'category', 'is_active'];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

class NewsletterAutomation extends Model
{
    public const TRIGGERS = [
        'welcome' => 'Welcome Email',
        'first_purchase' => 'First Purchase',
        'abandoned_customer' => 'Abandoned Customer',
        'birthday' => 'Birthday',
        'new_product' => 'New Product',
        'sale' => 'Sale Notification',
        'back_in_stock' => 'Back in Stock',
        'discount' => 'Discount Campaign',
    ];

    protected $fillable = [
        'name', 'trigger', 'template_id', 'subject', 'content',
        'settings', 'audience', 'is_active', 'triggered_count',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NewsletterTemplate::class, 'template_id');
    }
}

class NewsletterSetting extends Model
{
    public const PREFERENCES = [
        'new_products',
        'promotions',
        'discounts',
        'blog',
        'recommendations',
        'special_offers',
    ];

    protected $fillable = [
        'from_name', 'from_email', 'reply_to_email', 'queue_enabled',
        'batch_size', 'rate_per_minute', 'retry_attempts', 'retry_delay_minutes',
        'track_opens', 'track_clicks', 'track_unsubscribes', 'track_bounces',
        'double_opt_in', 'privacy_text', 'permission_overrides',
    ];

    protected function casts(): array
    {
        return [
            'queue_enabled' => 'boolean',
            'track_opens' => 'boolean',
            'track_clicks' => 'boolean',
            'track_unsubscribes' => 'boolean',
            'track_bounces' => 'boolean',
            'double_opt_in' => 'boolean',
            'permission_overrides' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }
}