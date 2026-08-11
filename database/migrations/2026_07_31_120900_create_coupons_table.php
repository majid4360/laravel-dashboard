<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->string('discount_type')->default('percentage'); // percentage, fixed, free_shipping
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('min_purchase', 12, 2)->nullable();
            $table->decimal('max_purchase', 12, 2)->nullable();
            $table->unsignedInteger('usage_limit')->default(0);
            $table->unsignedInteger('usage_per_customer')->default(0);
            $table->date('start_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->json('restrictions')->nullable(); // products, categories, exclude_products, exclude_categories, emails, phones, first_purchase, returning_customer
            $table->boolean('is_active')->default(true);
            $table->boolean('stackable')->default(false);
            $table->timestamps();

            $table->index(['code', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
