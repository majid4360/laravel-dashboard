<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title');
            $table->text('message');
            $table->string('image')->nullable();
            $table->string('icon')->nullable();
            $table->string('badge')->nullable();
            $table->string('url')->nullable();
            $table->json('action_buttons')->nullable();
            $table->string('priority')->default('normal'); // very-low, low, normal, high
            $table->unsignedInteger('ttl')->default(86400);
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active']);
        });

        Schema::create('push_automations', function (Blueprint $table) {
            $table->id();
            $table->string('event'); // unique event key
            $table->string('name');
            $table->string('category')->nullable(); // product, category, customer, cart, order, appointment, coupon, review, blog
            $table->boolean('is_enabled')->default(false);
            $table->string('title');
            $table->text('message');
            $table->string('image')->nullable();
            $table->string('icon')->nullable();
            $table->string('badge')->nullable();
            $table->string('url')->nullable();
            $table->json('action_buttons')->nullable();
            $table->string('priority')->default('normal');
            $table->unsignedInteger('ttl')->default(86400);
            $table->json('conditions')->nullable(); // rule conditions
            $table->string('delay_minutes')->nullable();
            $table->string('schedule_type')->default('immediate'); // immediate, specific_date, daily, weekly, monthly, yearly
            $table->timestamp('scheduled_at')->nullable();
            $table->string('schedule_cron')->nullable();
            $table->timestamps();

            $table->unique('event');
            $table->index(['category', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_automations');
        Schema::dropIfExists('push_templates');
    }
};
