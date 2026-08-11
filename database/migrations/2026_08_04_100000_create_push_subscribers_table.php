<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscribers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('endpoint')->unique();
            $table->text('p256dh')->nullable();
            $table->text('auth_secret')->nullable();
            $table->string('device_name')->nullable();
            $table->string('browser')->nullable();
            $table->string('os')->nullable();
            $table->string('device_type')->default('unknown'); // mobile, tablet, desktop
            $table->string('country')->nullable();
            $table->string('language')->nullable();
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->string('status')->default('active'); // active, disabled
            $table->string('token')->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'user_id']);
        });

        Schema::create('push_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained('push_subscribers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('promotions')->default(true);
            $table->boolean('new_products')->default(true);
            $table->boolean('price_drops')->default(true);
            $table->boolean('order_updates')->default(true);
            $table->boolean('blog_news')->default(true);
            $table->boolean('appointment_reminders')->default(true);
            $table->boolean('restock_notifications')->default(true);
            $table->timestamps();

            $table->unique('subscriber_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_preferences');
        Schema::dropIfExists('push_subscribers');
    }
};
