<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique()->nullable();
            $table->decimal('regular_price', 12, 4)->nullable();
            $table->decimal('sale_price', 12, 4)->nullable();
            $table->datetime('sale_price_from')->nullable();
            $table->datetime('sale_price_to')->nullable();
            $table->decimal('stock_quantity', 10, 2)->nullable();
            $table->string('stock_status')->default('instock');
            $table->string('main_image')->nullable();
            $table->json('gallery_images')->nullable();
            $table->json('attributes')->nullable(); // {"color": "red", "size": "large"}
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variations');
    }
};
