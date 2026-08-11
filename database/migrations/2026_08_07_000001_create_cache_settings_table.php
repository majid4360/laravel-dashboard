<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            'enabled' => '1',
            'default_ttl' => '300',
            'enable_warming' => '1',
            'enable_automatic_cleanup' => '1',
            'cleanup_frequency' => 'hourly',
            'cleanup_custom_cron' => '',
            'cleanup_actions' => '["clear_expired"]',
            'max_cache_size_mb' => '100',
            'compression_enabled' => '0',
            'cache_prefix' => '',
            'log_operations' => '1',
            'email_alerts_enabled' => '0',
            'email_alerts_to' => '',
            'enable_debug' => '0',
            'enable_statistics' => '1',
            'api_token' => '',
            'size_threshold_mb' => '80',
            'hit_rate_drop_threshold' => '20',
            'warm_homepage' => '1',
            'warm_categories' => '1',
            'warm_featured_products' => '1',
            'warm_popular_products' => '1',
            'warm_product_pages' => '1',
            'warm_menus' => '1',
            'warm_settings' => '1',
            'warm_sitemap' => '1',
            'backup_before_clear' => '0',
            'last_clear_at' => '',
            'last_cleanup_at' => '',
            'last_warm_at' => '',
            'op_progress' => '',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('cache_settings')->insert([
                'key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_settings');
    }
};
