<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_meta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->decimal('regular_price', 12, 4)->nullable();
            $table->decimal('sale_price', 12, 4)->nullable();
            $table->datetime('sale_price_from')->nullable();
            $table->datetime('sale_price_to')->nullable();

            $table->boolean('manage_stock')->default(false);
            $table->string('stock_status')->default('instock'); // instock, outofstock, onbackorder
            $table->decimal('stock_quantity', 10, 2)->nullable();
            $table->decimal('low_stock_amount', 10, 2)->nullable();
            $table->boolean('sold_individually')->default(false);

            $table->string('tax_status')->default('taxable'); // taxable, shipping, none
            $table->string('tax_class')->nullable();

            $table->decimal('weight', 10, 2)->nullable();
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();

            $table->text('purchase_note')->nullable();

            $table->timestamps();

            $table->unique('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_meta');
    }
};
