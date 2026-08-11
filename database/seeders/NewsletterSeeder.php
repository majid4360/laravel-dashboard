<?php

namespace Database\Seeders;

use App\Models\NewsletterAutomation;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterPreference;
use App\Models\NewsletterSetting;
use App\Models\NewsletterSubscriber;
use App\Models\NewsletterTag;
use App\Models\NewsletterTemplate;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NewsletterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
        $this->seedTags();
        $this->seedTemplates();
        $this->seedSubscribers();
        $this->seedCampaigns();
        $this->seedAutomations();
        $this->seedRolePermissions();
    }

    private function seedSettings(): void
    {
        NewsletterSetting::updateOrCreate(
            ['id' => 1],
            [
                'from_name' => config('app.name', 'Our Store'),
                'from_email' => config('mail.from.address'),
                'reply_to_email' => config('mail.from.address'),
                'queue_enabled' => true,
                'batch_size' => 100,
                'rate_per_minute' => 60,
                'retry_attempts' => 3,
                'retry_delay_minutes' => 5,
                'track_opens' => true,
                'track_clicks' => true,
                'track_unsubscribes' => true,
                'track_bounces' => false,
                'double_opt_in' => true,
                'privacy_text' => 'We respect your inbox. You can unsubscribe or adjust your preferences at any time.',
                'permission_overrides' => null,
            ]
        );
    }

    private function seedTags(): void
    {
        $tags = [
            ['name' => 'VIP', 'color' => '#f59e0b'],
            ['name' => 'New Subscriber', 'color' => '#10b981'],
            ['name' => 'Frequent Buyer', 'color' => '#6366f1'],
            ['name' => 'At Risk', 'color' => '#ef4444'],
            ['name' => 'Imported', 'color' => '#8b5cf6'],
        ];

        foreach ($tags as $tag) {
            NewsletterTag::updateOrCreate(['name' => $tag['name']], $tag);
        }
    }

    private function seedTemplates(): void
    {
        $templates = [
            [
                'name' => 'Welcome Email',
                'subject' => 'Welcome to {store_name}!',
                'category' => 'welcome',
                'is_active' => true,
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'Welcome to the family!', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => "Hi {first_name},\n\nThanks for joining {store_name}. We're excited to have you on board. Here's a little taste of what's coming your way — exclusive offers, early access to sales, and product drops before anyone else."]],
                    ['type' => 'button', 'data' => ['label' => 'Explore the Store', 'url' => '{store_url}', 'color' => '#6366f1']],
                    ['type' => 'divider', 'data' => []],
                    ['type' => 'paragraph', 'data' => ['text' => 'If you have any questions, just hit reply — we read everything.']],
                ]),
            ],
            [
                'name' => 'New Product Alert',
                'subject' => 'New arrivals just dropped at {store_name}',
                'category' => 'new_product',
                'is_active' => true,
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'Fresh off the shelf', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, check out our newest products before they sell out!']],
                    ['type' => 'product_grid', 'data' => ['order' => 'latest', 'limit' => 4, 'product_ids' => []]],
                    ['type' => 'button', 'data' => ['label' => 'Shop New Arrivals', 'url' => '{store_url}/shop', 'color' => '#6366f1']],
                ]),
            ],
            [
                'name' => 'Sale Announcement',
                'subject' => '🔥 Big Sale at {store_name} — up to 50% off',
                'category' => 'sale',
                'is_active' => true,
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'SALE! Up to 50% off', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, our biggest sale of the season is here. Stock up while it lasts!']],
                    ['type' => 'button', 'data' => ['label' => 'Shop the Sale', 'url' => '{store_url}/shop', 'color' => '#EF4444']],
                    ['type' => 'divider', 'data' => []],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hurry — sale ends soon.']],
                ]),
            ],
            [
                'name' => 'Monthly Newsletter',
                'subject' => 'Your {store_name} monthly roundup',
                'category' => 'newsletter',
                'is_active' => true,
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'What\'s new this month', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, here\'s everything you need to know from the past month at {store_name}.']],
                    ['type' => 'product_grid', 'data' => ['order' => 'best_selling', 'limit' => 4, 'product_ids' => []]],
                    ['type' => 'button', 'data' => ['label' => 'Read More', 'url' => '{store_url}', 'color' => '#6366f1']],
                ]),
            ],
            [
                'name' => 'Abandoned Cart Reminder',
                'subject' => 'You left something behind at {store_name}',
                'category' => 'abandoned',
                'is_active' => true,
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'Almost there!', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, you left items in your cart. Complete your order before they\'re gone!']],
                    ['type' => 'button', 'data' => ['label' => 'Complete My Order', 'url' => '{store_url}/checkout', 'color' => '#10b981']],
                ]),
            ],
        ];

        foreach ($templates as $tpl) {
            NewsletterTemplate::updateOrCreate(['name' => $tpl['name']], $tpl);
        }
    }

    private function seedSubscribers(): void
    {
        $vipTag = NewsletterTag::where('name', 'VIP')->value('id');
        $newTag = NewsletterTag::where('name', 'New Subscriber')->value('id');
        $frequentTag = NewsletterTag::where('name', 'Frequent Buyer')->value('id');
        $atRiskTag = NewsletterTag::where('name', 'At Risk')->value('id');

        $subs = [
            [
                'email' => 'sara@example.com',
                'first_name' => 'Sara',
                'last_name' => 'Ahmadi',
                'status' => NewsletterSubscriber::STATUS_ACTIVE,
                'source' => 'footer',
                'tags' => [$vipTag, $frequentTag],
            ],
            [
                'email' => 'mehdi@example.com',
                'first_name' => 'Mehdi',
                'last_name' => 'Karimi',
                'status' => NewsletterSubscriber::STATUS_ACTIVE,
                'source' => 'checkout',
                'tags' => [$vipTag],
            ],
            [
                'email' => 'niloofar@example.com',
                'first_name' => 'Niloofar',
                'last_name' => 'Rezaei',
                'status' => NewsletterSubscriber::STATUS_PENDING,
                'source' => 'public_form',
                'tags' => [$newTag],
            ],
            [
                'email' => 'ali@example.com',
                'first_name' => 'Ali',
                'last_name' => 'Moradi',
                'status' => NewsletterSubscriber::STATUS_ACTIVE,
                'source' => 'import',
                'tags' => [$atRiskTag],
            ],
            [
                'email' => 'mina@example.com',
                'first_name' => 'Mina',
                'last_name' => 'Hosseini',
                'status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED,
                'source' => 'footer',
                'tags' => [],
            ],
        ];

        foreach ($subs as $i => $def) {
            $token = Str::random(64);

            $sub = NewsletterSubscriber::updateOrCreate(
                ['email' => $def['email']],
                [
                    'first_name' => $def['first_name'],
                    'last_name' => $def['last_name'],
                    'status' => $def['status'],
                    'subscribed_at' => $def['status'] === NewsletterSubscriber::STATUS_PENDING ? null : now()->subDays($i * 3 + 2),
                    'confirmed_at' => $def['status'] === NewsletterSubscriber::STATUS_PENDING ? null : now()->subDays($i * 3 + 2),
                    'unsubscribed_at' => $def['status'] === NewsletterSubscriber::STATUS_UNSUBSCRIBED ? now()->subDays(7) : null,
                    'source' => $def['source'],
                    'ip_address' => '127.0.0.1',
                    'confirmation_token' => $def['status'] === NewsletterSubscriber::STATUS_PENDING ? Str::random(64) : null,
                    'confirmation_token_expires_at' => $def['status'] === NewsletterSubscriber::STATUS_PENDING ? now()->addDays(7) : null,
                    'unsubscribe_token' => $token,
                    'tags' => $def['tags'],
                ]
            );

            foreach (NewsletterPreference::CATEGORIES as $key => $label) {
                NewsletterPreference::updateOrCreate(
                    ['subscriber_id' => $sub->id, 'category' => $key],
                    ['enabled' => true]
                );
            }
        }
    }

    private function seedCampaigns(): void
    {
        $sara = NewsletterSubscriber::where('email', 'sara@example.com')->first();
        $mehdi = NewsletterSubscriber::where('email', 'mehdi@example.com')->first();
        $ali = NewsletterSubscriber::where('email', 'ali@example.com')->first();

        $campaigns = [
            [
                'name' => 'March Sale Announcement',
                'subject' => 'March Sale — up to 40% off!',
                'preview_text' => 'Our biggest sale of the season is here. Shop now.',
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'March Sale is LIVE!', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, enjoy up to 40% off sitewide for a limited time.']],
                    ['type' => 'button', 'data' => ['label' => 'Shop the Sale', 'url' => '{store_url}/shop', 'color' => '#EF4444']],
                ]),
                'status' => NewsletterCampaign::STATUS_SENT,
                'recipient_count' => 3,
                'sent_count' => 3,
                'delivered_count' => 3,
                'opened_count' => 2,
                'clicked_count' => 1,
                'started_at' => now()->subDays(5),
                'completed_at' => now()->subDays(4),
            ],
            [
                'name' => 'New Arrivals Preview',
                'subject' => 'New Arrivals — First Look',
                'preview_text' => 'Be the first to see our newest products.',
                'content' => json_encode([
                    ['type' => 'heading', 'data' => ['text' => 'Fresh Arrivals', 'level' => 'h2']],
                    ['type' => 'paragraph', 'data' => ['text' => 'Hi {first_name}, get an early look at what just landed.']],
                    ['type' => 'product_grid', 'data' => ['order' => 'latest', 'limit' => 4, 'product_ids' => []]],
                ]),
                'status' => NewsletterCampaign::STATUS_SCHEDULED,
                'scheduled_at' => now()->addDays(2),
            ],
        ];

        foreach ($campaigns as $def) {
            $campaign = NewsletterCampaign::updateOrCreate(
                ['name' => $def['name']],
                collect($def)->except('name')->all()
            );

            if ($def['status'] === NewsletterCampaign::STATUS_SENT && $campaign->recipients()->count() === 0) {
                foreach ([$sara, $mehdi, $ali] as $sub) {
                    if ($sub) {
                        $campaign->recipients()->create([
                            'subscriber_id' => $sub->id,
                            'status' => 'delivered',
                            'sent_at' => now()->subDays(5),
                        ]);
                    }
                }
            }
        }
    }

    private function seedAutomations(): void
    {
        $welcomeTpl = NewsletterTemplate::where('name', 'Welcome Email')->value('id');
        $abandonedTpl = NewsletterTemplate::where('name', 'Abandoned Cart Reminder')->value('id');
        $saleTpl = NewsletterTemplate::where('name', 'Sale Announcement')->value('id');

        $automations = [
            [
                'name' => 'Welcome Series',
                'trigger' => 'welcome',
                'template_id' => $welcomeTpl,
                'subject' => 'Welcome to {store_name}!',
                'settings' => ['delay_days' => 0],
                'is_active' => true,
            ],
            [
                'name' => 'Abandoned Cart Follow-up',
                'trigger' => 'abandoned_customer',
                'template_id' => $abandonedTpl,
                'subject' => 'You left something behind',
                'settings' => ['delay_days' => 1, 'send_after_days' => 3],
                'is_active' => true,
            ],
            [
                'name' => 'Product Launch Alert',
                'trigger' => 'new_product',
                'template_id' => null,
                'subject' => 'New arrivals at {store_name}',
                'settings' => ['delay_days' => 0],
                'is_active' => true,
            ],
            [
                'name' => 'Flash Sale Blast',
                'trigger' => 'sale',
                'template_id' => $saleTpl,
                'subject' => '⚡ Flash Sale ends soon!',
                'settings' => ['delay_days' => 0],
                'is_active' => false,
            ],
        ];

        foreach ($automations as $def) {
            NewsletterAutomation::updateOrCreate(
                ['name' => $def['name']],
                $def
            );
        }
    }

    private function seedRolePermissions(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        if (!$customerRole) {
            return;
        }

        $routes = [
            'newsletter.dashboard',
            'newsletter.subscribers',
            'newsletter.campaigns',
            'newsletter.campaigns.create',
            'newsletter.campaigns.edit',
            'newsletter.templates',
            'newsletter.templates.create',
            'newsletter.templates.edit',
            'newsletter.automations',
            'newsletter.settings',
        ];

        foreach ($routes as $route) {
            RolePermission::firstOrCreate(
                ['role_id' => $customerRole->id, 'route_name' => $route],
                ['role_id' => $customerRole->id, 'route_name' => $route]
            );
        }
    }
}