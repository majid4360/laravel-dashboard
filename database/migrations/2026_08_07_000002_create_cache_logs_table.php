<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('cache_type')->nullable();
            $table->string('status')->default('success');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('files_removed')->nullable();
            $table->unsignedBigInteger('size_removed')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('cache_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_logs');
    }
};
