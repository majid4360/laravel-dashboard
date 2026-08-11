<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('flat_rate'); // flat_rate, free_shipping, local_pickup, weight_based, price_based, table_rate
            $table->decimal('cost', 12, 2)->default(0);
            $table->decimal('free_threshold', 12, 2)->nullable();
            $table->json('rates')->nullable(); // table/weight/price based rates
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('shipping_zone_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};
