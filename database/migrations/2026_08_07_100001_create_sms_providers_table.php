<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_providers', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('driver')->default('logger');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->string('sender')->nullable();
            $table->integer('priority')->default(0);
            $table->json('config_fields')->nullable();
            $table->json('config')->nullable();
            $table->integer('timeout')->default(30);
            $table->integer('max_per_minute')->default(60);
            $table->text('description')->nullable();
            $table->integer('failover_order')->nullable();
            $table->string('selection_rule')->default('primary'); // primary, round_robin, country, cost, priority
            $table->json('credentials')->nullable();
            $table->json('settings')->nullable();
            $table->decimal('balance', 15, 2)->nullable();
            $table->string('currency')->nullable();
            $table->timestamp('balance_checked_at')->nullable();
            $table->string('connection_status')->nullable(); // untested, connected, failed
            $table->string('connection_message')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->integer('total_sent')->default(0);
            $table->integer('total_failed')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_providers');
    }
};