<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Subscribers
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending'); // subscribed|unsubscribed|pending|bounced|suppressed
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('source')->nullable(); // footer|checkout|account|import|automation
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->json('tags')->nullable(); // auto tags from import
            $table->text('notes')->nullable();
            $table->timestamp('last_email_sent_at')->nullable();
            $table->timestamp('last_email_opened_at')->nullable();
            $table->timestamp('last_link_clicked_at')->nullable();
            $table->string('confirmation_token', 64)->nullable();
            $table->timestamp('confirmation_token_expires_at')->nullable();
            $table->string('unsubscribe_token', 64)->unique()->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('status');
            $table->index('subscribed_at');
        });

        // Subscriber preferences
        Schema::create('newsletter_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->string('category')->default('promotions'); // new_products|promotions|discounts|blog|recommendations|special_offers
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['subscriber_id', 'category']);
        });

        // Tags
        Schema::create('newsletter_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color')->default('#6366f1');
            $table->timestamps();
        });

        Schema::create('newsletter_subscriber_tag', function (Blueprint $table) {
            $table->foreignId('subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('newsletter_tags')->cascadeOnDelete();
            $table->primary(['subscriber_id', 'tag_id']);
        });

        // Campaigns
        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->string('preview_text')->nullable();
            $table->string('from_name')->nullable();
            $table->string('from_email')->nullable();
            $table->string('reply_to_email')->nullable();
            $table->longText('content'); // JSON blocks
            $table->json('audience')->nullable(); // segment criteria
            $table->string('status')->default('draft'); // draft|scheduled|sending|sent|paused|cancelled|failed
            $table->timestamp('scheduled_at')->nullable();
            $table->string('timezone')->nullable();
            $table->integer('recipient_count')->default(0);
            $table->integer('sent_count')->default(0);
            $table->integer('delivered_count')->default(0);
            $table->integer('opened_count')->default(0);
            $table->integer('clicked_count')->default(0);
            $table->integer('bounced_count')->default(0);
            $table->integer('unsubscribed_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
            $table->index('scheduled_at');
        });

        // Campaign recipients
        Schema::create('newsletter_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->string('status')->default('queued'); // queued|processing|sent|delivered|opened|clicked|failed|bounced|unsubscribed|suppressed
            $table->string('message_id')->nullable();
            $table->integer('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'status']);
            $table->index('subscriber_id');
        });

        // Campaign events (opens, clicks, bounces, unsubscribes)
        Schema::create('newsletter_campaign_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('newsletter_campaign_recipients')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('newsletter_subscribers')->nullOnDelete();
            $table->string('type'); // opened|clicked|bounced|unsubscribed|failed|delivered|suppressed
            $table->string('url')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'type']);
        });

        // Email templates (reusable)
        Schema::create('newsletter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject')->nullable();
            $table->longText('content'); // JSON blocks
            $table->string('category')->default('general'); // welcome|new_product|sale|holiday|discount|newsletter|abandoned|recommendation
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Automations
        Schema::create('newsletter_automations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger'); // welcome|first_purchase|abandoned_customer|birthday|new_product|sale|back_in_stock|discount
            $table->foreignId('template_id')->nullable()->constrained('newsletter_templates')->nullOnDelete();
            $table->string('subject')->nullable();
            $table->longText('content')->nullable();
            $table->json('settings')->nullable(); // delay_days, send_after_days, coupon_code etc.
            $table->string('audience')->nullable(); // segment criteria string
            $table->boolean('is_active')->default(true);
            $table->integer('triggered_count')->default(0);
            $table->timestamps();
        });

        // Settings (single row)
        Schema::create('newsletter_settings', function (Blueprint $table) {
            $table->id();
            $table->string('from_name')->nullable();
            $table->string('from_email')->nullable();
            $table->string('reply_to_email')->nullable();
            $table->boolean('queue_enabled')->default(true);
            $table->integer('batch_size')->default(100);
            $table->integer('rate_per_minute')->default(60);
            $table->integer('retry_attempts')->default(3);
            $table->integer('retry_delay_minutes')->default(5);
            $table->boolean('track_opens')->default(true);
            $table->boolean('track_clicks')->default(true);
            $table->boolean('track_unsubscribes')->default(true);
            $table->boolean('track_bounces')->default(false);
            $table->boolean('double_opt_in')->default(true);
            $table->text('privacy_text')->nullable();
            $table->json('permission_overrides')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_settings');
        Schema::dropIfExists('newsletter_automations');
        Schema::dropIfExists('newsletter_templates');
        Schema::dropIfExists('newsletter_campaign_events');
        Schema::dropIfExists('newsletter_campaign_recipients');
        Schema::dropIfExists('newsletter_campaigns');
        Schema::dropIfExists('newsletter_subscriber_tag');
        Schema::dropIfExists('newsletter_tags');
        Schema::dropIfExists('newsletter_preferences');
        Schema::dropIfExists('newsletter_subscribers');
    }
};