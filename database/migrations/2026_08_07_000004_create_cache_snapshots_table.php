<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_snapshots', function (Blueprint $table) {
            $table->id();
            $table->timestamp('captured_at');
            $table->unsignedInteger('entries')->default(0);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('hits')->default(0);
            $table->unsignedInteger('misses')->default(0);
            $table->decimal('hit_rate', 5, 2)->nullable();
            $table->unsignedBigInteger('memory_bytes')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index('captured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_snapshots');
    }
};
