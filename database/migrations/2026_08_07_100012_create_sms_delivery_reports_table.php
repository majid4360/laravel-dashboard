<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_delivery_reports', function (Blueprint $table) {
            $table->id();
            $table->string('provider_message_id')->index();
            $table->string('phone');
            $table->string('status')->default('pending'); // delivered, failed, pending, rejected, unknown
            $table->string('operator')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->unique('provider_message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_delivery_reports');
    }
};