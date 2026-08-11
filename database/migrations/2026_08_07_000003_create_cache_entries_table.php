<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_entries', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('category')->default('app');
            $table->string('value_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('accessed_count')->default(0);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();

            $table->index('category');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_entries');
    }
};
