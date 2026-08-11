<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sms_provider_id')->constrained('sms_providers')->cascadeOnDelete();
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('currency', 10)->default('IRR');
            $table->decimal('low_threshold', 15, 2)->default(10000);
            $table->text('last_response')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index('sms_provider_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_credits');
    }
};