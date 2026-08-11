<?php

namespace Database\Seeders;

use App\Models\PwaSetting;
use Illuminate\Database\Seeder;

class PwaSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'enabled' => '1',
            'app_name' => config('app.name', 'Laravel'),
            'short_name' => config('app.name', 'Laravel'),
            'description' => 'Progressive Web Application',
            'theme_color' => '#4f46e5',
            'background_color' => '#ffffff',
            'language' => 'en',
            'orientation' => 'any',
            'display_mode' => 'standalone',
            'start_url' => '/',
            'scope' => '/',
            'app_version' => '1.0.0',
            'categories' => '["shopping"]',
            'shortcuts' => '[]',
            'splash_background' => '#ffffff',
            'splash_background_dark' => '#111827',
            'splash_animation' => 'fade',
            'install_prompt_enabled' => '1',
            'install_prompt_title' => 'Install {app_name}',
            'install_prompt_message' => 'Get instant access with one tap.',
            'install_button_text' => 'Install App',
            'install_reminder_interval' => '3',
            'install_after_visits' => '2',
            'install_after_seconds' => '15',
            'offline_enabled' => '1',
            'offline_pages' => '["homepage","product","categories","blog","account","cart","static"]',
            'offline_message' => 'You are offline. Please check your connection and try again.',
            'offline_retry' => '1',
            'offline_assets' => '[]',
            'cache_strategy' => 'stale_while_revalidate',
            'cache_max_size' => '50',
            'cache_duration' => '86400',
            'auto_refresh' => '1',
            'update_strategy' => 'automatic',
            'background_sync' => '1',
            'sync_actions' => '["cart","wishlist","review","contact","appointment"]',
            'push_integration' => '1',
            'badge_count' => '1',
            'https_verify' => '1',
        ];

        foreach ($defaults as $key => $value) {
            if (!PwaSetting::where('key', $key)->exists()) {
                PwaSetting::set($key, $value);
            }
        }
    }
}
