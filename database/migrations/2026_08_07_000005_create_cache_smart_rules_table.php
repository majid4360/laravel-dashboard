<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_smart_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->json('cache_types');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_smart_rules');
    }
};
