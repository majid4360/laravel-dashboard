<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            // General
            'site_name' => 'My Website',
            'site_tagline' => 'Tagline here',
            'site_description' => '',
            'admin_email' => '',
            'default_timezone' => 'UTC',
            'default_currency' => 'USD',
            // Security
            'force_https' => '0',
            'registration_enabled' => '1',
            'min_password_length' => '8',
            'login_attempts' => '5',
            // Notifications
            'notify_email' => '0',
            'notify_sms' => '0',
            'notify_orders' => '1',
            'notify_messages' => '1',
            'notify_promotions' => '0',
            // Integrations
            'google_analytics_id' => '',
            'recaptcha_site_key' => '',
            'recaptcha_secret_key' => '',
            'mailchimp_api_key' => '',
            'sms_provider' => '',
            'sms_api_key' => '',
            // About Us
            'about_image' => null,
            'about_title' => '',
            'about_description_1' => '',
            'about_description_2' => '',
            // Contact Us
            'contact_address' => '',
            'contact_phone' => '',
            'contact_phone_2' => '',
            'contact_mobile' => '',
            'contact_fax' => '',
            'contact_email' => '',
            'contact_facebook' => '',
            'contact_instagram' => '',
            'contact_twitter' => '',
            'contact_linkedin' => '',
            'contact_whatsapp' => '',
            'contact_telegram' => '',
            'contact_map_embed' => '',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
