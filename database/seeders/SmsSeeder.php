<?php

namespace Database\Seeders;

use App\Models\SmsProvider;
use App\Models\SmsSetting;
use App\Models\SmsShortcode;
use App\Models\SmsTemplate;
use Illuminate\Database\Seeder;

class SmsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProviders();
        $this->seedTemplates();
        $this->seedShortcodes();
        $this->seedSettings();
    }

    private function seedProviders(): void
    {
        $definitions = [
            [
                'slug' => 'kavenegar',
                'name' => 'Kavenegar',
                'driver' => 'kavenegar',
                'sender' => '10004346',
                'config_fields' => [
                    ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password'],
                    ['key' => 'sender', 'label' => 'Sender / Line', 'type' => 'text'],
                ],
                'config' => [],
                'timeout' => 10,
                'max_per_minute' => 60,
                'description' => 'Kavenegar SMS gateway (Iran)',
                'priority' => 1,
                'failover_order' => 1,
                'selection_rule' => 'round-robin',
                'is_active' => false,
            ],
            [
                'slug' => 'ghasedak',
                'name' => 'Ghasedak',
                'driver' => 'ghasedak',
                'sender' => '30005088',
                'config_fields' => [
                    ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password'],
                    ['key' => 'sender', 'label' => 'Sender / Line', 'type' => 'text'],
                ],
                'config' => [],
                'timeout' => 10,
                'max_per_minute' => 60,
                'description' => 'Ghasedak SMS gateway (Iran)',
                'priority' => 2,
                'failover_order' => 2,
                'selection_rule' => 'round-robin',
                'is_active' => false,
            ],
            [
                'slug' => 'smsir',
                'name' => 'SMS.IR',
                'driver' => 'smsir',
                'sender' => '30007732909090',
                'config_fields' => [
                    ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password'],
                    ['key' => 'secret_key', 'label' => 'Secret Key', 'type' => 'password'],
                    ['key' => 'line_number', 'label' => 'Line Number', 'type' => 'text'],
                ],
                'config' => [],
                'timeout' => 10,
                'max_per_minute' => 60,
                'description' => 'SMS.IR gateway (Iran)',
                'priority' => 3,
                'failover_order' => 3,
                'selection_rule' => 'round-robin',
                'is_active' => false,
            ],
            [
                'slug' => 'melipayamak',
                'name' => 'Melipayamak',
                'driver' => 'melipayamak',
                'sender' => '50002710027100',
                'config_fields' => [
                    ['key' => 'username', 'label' => 'Username', 'type' => 'text'],
                    ['key' => 'password', 'label' => 'Password', 'type' => 'password'],
                    ['key' => 'from', 'label' => 'From', 'type' => 'text'],
                ],
                'config' => [],
                'timeout' => 10,
                'max_per_minute' => 60,
                'description' => 'Melipayamak SMS gateway (Iran)',
                'priority' => 4,
                'failover_order' => 4,
                'selection_rule' => 'round-robin',
                'is_active' => false,
            ],
            [
                'slug' => 'logger',
                'name' => 'Logger (Test)',
                'driver' => 'logger',
                'sender' => 'test-sender',
                'config_fields' => [],
                'config' => ['channel' => 'stack'],
                'timeout' => 5,
                'max_per_minute' => 1000,
                'description' => 'Writes messages to the log — useful for testing without a real gateway.',
                'priority' => 0,
                'failover_order' => 0,
                'selection_rule' => 'round-robin',
                'is_active' => true,
                'is_default' => true,
            ],
        ];

        foreach ($definitions as $def) {
            $def['is_active'] = $def['is_active'] ?? false;
            $def['is_default'] = $def['is_default'] ?? false;

            SmsProvider::updateOrCreate(['slug' => $def['slug']], $def);
        }
    }

    private function seedTemplates(): void
    {
        $logger = SmsProvider::where('slug', 'logger')->value('id');

        $templates = [
            [
                'name' => 'Welcome',
                'type' => 'text',
                'template' => 'Hi {customer_name}, welcome to {site_name}! Enjoy your shopping.',
                'variables' => ['customer_name', 'site_name'],
                'description' => 'Sent when a new customer registers.',
                'is_active' => true,
            ],
            [
                'name' => 'Verification Code',
                'type' => 'pattern',
                'pattern_id' => null,
                'template' => 'Your {site_name} verification code is {otp}. It expires in 5 minutes.',
                'variables' => ['site_name', 'otp'],
                'description' => 'OTP / login verification message.',
                'is_active' => true,
            ],
            [
                'name' => 'Phone Verification',
                'type' => 'otp',
                'pattern_id' => null,
                'template' => '{site_name}: your signup verification code is {otp}. It expires in 5 minutes.',
                'variables' => ['site_name', 'otp'],
                'description' => 'Sent when a customer registers with their phone number.',
                'is_active' => true,
            ],
            [
                'name' => 'Order Shipped',
                'type' => 'text',
                'template' => 'Hi {customer_name}, your order #{order_number} has shipped! Track it from your account.',
                'variables' => ['customer_name', 'order_number'],
                'description' => 'Order fulfillment notification.',
                'is_active' => true,
            ],
            [
                'name' => 'Cart Reminder',
                'type' => 'text',
                'template' => '{customer_name}, you left items in your cart at {site_name}. Complete your order today!',
                'variables' => ['customer_name', 'site_name'],
                'description' => 'Abandoned cart reminder.',
                'is_active' => true,
            ],
            [
                'name' => 'Flash Sale',
                'type' => 'text',
                'template' => '⚡ FLASH SALE at {site_name} — up to {discount}% off! Shop before it ends.',
                'variables' => ['site_name', 'discount'],
                'description' => 'Promotional flash sale broadcast.',
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            $template['provider_id'] = $logger;
            $template['pattern_id'] = $template['pattern_id'] ?? null;

            SmsTemplate::updateOrCreate(['name' => $template['name']], $template);
        }
    }

    private function seedShortcodes(): void
    {
        $shortcodes = [
            ['code' => 'site_name', 'name' => 'Your Store', 'description' => 'Store display name', 'has_value' => false, 'is_active' => true],
            ['code' => 'customer_name', 'name' => 'Customer', 'description' => 'Customer first/last name', 'has_value' => false, 'is_active' => true],
            ['code' => 'order_number', 'name' => 'Order', 'description' => 'Order number', 'has_value' => false, 'is_active' => true],
            ['code' => 'product_name', 'name' => 'Product', 'description' => 'Product name', 'has_value' => false, 'is_active' => true],
            ['code' => 'otp', 'name' => 'OTP', 'description' => 'One-time passcode', 'has_value' => false, 'is_active' => true],
            ['code' => 'discount', 'name' => 'Discount', 'description' => 'Discount percentage', 'has_value' => false, 'is_active' => true],
            ['code' => 'price', 'name' => 'Price', 'description' => 'Price placeholder', 'has_value' => false, 'is_active' => true],
            ['code' => 'uuid', 'name' => 'value:uuid', 'description' => 'Generates a random UUID', 'has_value' => true, 'is_active' => true],
            ['code' => 'random', 'name' => 'value:random:8', 'description' => 'Generates a random code (value:random:N)', 'has_value' => true, 'is_active' => true],
        ];

        foreach ($shortcodes as $shortcode) {
            SmsShortcode::updateOrCreate(['code' => $shortcode['code']], $shortcode);
        }
    }

    private function seedSettings(): void
    {
        $defaultProvider = SmsProvider::where('is_default', true)->value('id');

        SmsSetting::updateOrCreate(
            ['id' => 1],
            [
                'default_provider_id' => $defaultProvider,
                'app_name' => 'Admin Dashboard',
                'status' => 'active',
                'log_enabled' => true,
                'log_level' => 'error',
                'sms_ir_token' => null,
            ]
        );
    }
}