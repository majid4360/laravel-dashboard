<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pwa_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('pwa_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_name')->nullable();
            $table->string('browser')->nullable();
            $table->string('os')->nullable();
            $table->string('device_type')->default('unknown');
            $table->string('country')->nullable();
            $table->string('language')->nullable();
            $table->string('screen_resolution')->nullable();
            $table->string('app_version')->nullable();
            $table->string('install_source')->default('banner'); // banner, manual, sw, splash
            $table->string('status')->default('installed'); // installed, active, uninstalled
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('uninstalled_at')->nullable();
            $table->string('token')->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'installed_at']);
        });

        Schema::create('pwa_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->nullable()->constrained('pwa_installations')->nullOnDelete();
            $table->string('event')->nullable(); // install, prompt_shown, prompt_accepted, prompt_dismissed, visit, offline_visit, offline_page_view, offline_search, sync_failed, sync_success, update_success
            $table->string('path')->nullable();
            $table->string('device_type')->nullable();
            $table->string('os')->nullable();
            $table->string('browser')->nullable();
            $table->string('country')->nullable();
            $table->string('language')->nullable();
            $table->string('screen_resolution')->nullable();
            $table->string('app_version')->nullable();
            $table->text('data')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['event', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pwa_usage');
        Schema::dropIfExists('pwa_installations');
        Schema::dropIfExists('pwa_settings');
    }
};
