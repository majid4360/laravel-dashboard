<?php

namespace Database\Seeders;

use App\Models\PushAutomation;
use App\Models\PushTemplate;
use Illuminate\Database\Seeder;

class PushSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Order Shipped',
                'title' => 'Your order has shipped! 🚚',
                'message' => 'Hi {customer_name}, your order #{order_number} is on the way. Track it here.',
                'url' => '/',
                'priority' => 'normal',
                'ttl' => 86400,
                'is_active' => true,
            ],
            [
                'name' => 'Price Drop Alert',
                'title' => 'Price drop! 🔥',
                'message' => 'Good news {customer_name}! {product_name} just dropped to ${price} (was ${old_price}).',
                'url' => '/',
                'priority' => 'high',
                'ttl' => 86400,
                'is_active' => true,
            ],
            [
                'name' => 'New Product',
                'title' => 'New arrival! ✨',
                'message' => 'Check out {product_name} — now available in the store.',
                'url' => '/',
                'priority' => 'normal',
                'ttl' => 86400,
                'is_active' => true,
            ],
            [
                'name' => 'Welcome',
                'title' => 'Welcome to {store_name}! 👋',
                'message' => 'Thanks for joining, {customer_name}. Enjoy a {discount}% off your first order.',
                'url' => '/',
                'priority' => 'high',
                'ttl' => 86400,
                'is_active' => true,
            ],
            [
                'name' => 'Cart Reminder',
                'title' => 'Don\'t forget your cart 🛒',
                'message' => 'You still have items in your cart. Complete your order before they\'re gone!',
                'url' => '/',
                'priority' => 'normal',
                'ttl' => 86400,
                'is_active' => true,
            ],
            [
                'name' => 'Flash Sale',
                'title' => 'FLASH SALE — up to {discount}% off! ⚡',
                'message' => 'Hurry {customer_name}, our flash sale ends soon. Shop now before it\'s over.',
                'url' => '/',
                'priority' => 'high',
                'ttl' => 43200,
                'is_active' => true,
            ],
            [
                'name' => 'Review Request',
                'title' => 'How was your order? ⭐',
                'message' => 'We\'d love your feedback on {product_name}. Leave a review and help others!',
                'url' => '/',
                'priority' => 'normal',
                'ttl' => 86400,
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            PushTemplate::updateOrCreate(['name' => $template['name']], $template);
        }

        // Ensure all automation events exist
        foreach (PushAutomation::allEvents() as $event => $meta) {
            PushAutomation::firstOrCreate(
                ['event' => $event],
                [
                    'name' => $meta['name'],
                    'category' => $meta['category'],
                    'is_enabled' => false,
                    'title' => $meta['name'],
                    'message' => 'Hey {customer_name}! Stay updated with our latest news.',
                    'url' => '/',
                    'priority' => 'normal',
                    'ttl' => 86400,
                    'conditions' => [],
                ]
            );
        }

        // Auto-enable a few common automations with sensible content
        $enabledDefaults = [
            'product.created' => [
                'title' => 'New product! ✨',
                'message' => 'Check out {product_name} — just added to the store.',
            ],
            'product.price_decreased' => [
                'title' => 'Price drop! 🔥',
                'message' => 'Good news! {product_name} just dropped to ${new_price} (was ${old_price}).',
            ],
            'order.shipped' => [
                'title' => 'Your order has shipped! 🚚',
                'message' => 'Hi {customer_name}, your order #{order_number} is on the way.',
            ],
            'customer.welcome' => [
                'title' => 'Welcome to the store! 👋',
                'message' => 'Thanks for joining, {customer_name}. Enjoy shopping with us!',
            ],
            'cart.abandoned' => [
                'title' => 'Don\'t forget your cart 🛒',
                'message' => 'You still have items in your cart. Complete your order before they\'re gone!',
            ],
            'review.request' => [
                'title' => 'How was your order? ⭐',
                'message' => 'We\'d love your feedback on your recent purchase.',
            ],
        ];

        foreach ($enabledDefaults as $event => $content) {
            $automation = PushAutomation::where('event', $event)->first();
            if ($automation) {
                $automation->update([
                    'is_enabled' => true,
                    'title' => $content['title'],
                    'message' => $content['message'],
                ]);
            }
        }
    }
}
