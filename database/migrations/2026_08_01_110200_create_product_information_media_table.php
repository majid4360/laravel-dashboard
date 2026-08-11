<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_information_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('product_information_sections')->cascadeOnDelete();
            $table->string('type')->default('image'); // youtube, vimeo, aparat, mp4, audio, pdf, image
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->string('url')->nullable();
            $table->string('thumbnail')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('section_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_information_media');
    }
};
