<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_rate_limits', function (Blueprint $table) {
            $table->id();
            $table->string('scope'); // phone, otp, provider, campaign, bulk
            $table->string('key');
            $table->timestamp('window_start');
            $table->integer('count')->default(0);
            $table->timestamps();

            $table->index(['scope', 'key', 'window_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_rate_limits');
    }
};