<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained('sms_providers')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('sms_templates')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->index();
            $table->foreignId('campaign_id')->nullable()->index();
            $table->string('to')->index();
            $table->text('message');
            $table->string('status')->default('pending')->index(); // pending, sent, delivered, failed, rejected
            $table->string('message_id')->nullable()->index();
            $table->decimal('cost', 15, 2)->nullable();
            $table->decimal('credits_deducted', 15, 2)->nullable();
            $table->text('error')->nullable();
            $table->json('provider_response')->nullable();
            $table->string('request_id')->nullable()->index();
            $table->string('type')->default('text')->index(); // text, pattern, otp, bulk, campaign
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};