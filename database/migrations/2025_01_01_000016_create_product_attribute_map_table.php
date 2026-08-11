<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_attribute_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_attribute_term_id')->constrained('product_attribute_terms')->cascadeOnDelete();
            $table->boolean('is_visible_on_product_page')->default(true);
            $table->boolean('is_used_for_variations')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'product_attribute_id', 'product_attribute_term_id'], 'attr_map_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attribute_map');
    }
};
