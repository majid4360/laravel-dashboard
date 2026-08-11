<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('default_provider_id')->nullable()->constrained('sms_providers')->nullOnDelete();
            $table->string('app_name')->nullable();
            $table->string('status')->default('active'); // active, maintenance, disabled
            $table->boolean('log_enabled')->default(true);
            $table->string('log_level')->default('all'); // all, errors_only, none
            $table->string('sms_ir_token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_settings');
    }
};