<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('torob_shop_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('integration_enabled')->default(false);
            $table->string('token_version', 10)->default('1');
            $table->string('page_size', 10)->default('100'); // 100 | 25 | 50 (page_size for product API)
            $table->string('product_sort', 25)->default('date_added_desc'); // date_added_desc | date_updated_desc
            $table->unsignedInteger('orders_sync_enabled')->default(0); // 0|1 per shop toggle
            $table->string('webhook_token')->nullable();               // Bearer token for outbound webhook
            $table->timestamps();
        });

        Schema::create('torob_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 10)->default('out'); // out = we push, in = Torob polls
            $table->string('endpoint', 255)->nullable();
            $table->string('status', 20)->default('success'); // success | failed | skipped
            $table->unsignedInteger('records')->default(0);
            $table->string('error', 500)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index('direction');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('torob_sync_logs');
        Schema::dropIfExists('torob_shop_settings');
    }
};