<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('instructions')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->decimal('additional_fee', 12, 2)->default(0);
            $table->string('supported_currencies')->nullable();
            $table->boolean('test_mode')->default(false);
            $table->json('api_keys')->nullable();
            $table->string('logo')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $methods = [
            ['Cash on Delivery', 'cod', true],
            ['Bank Transfer', 'bank_transfer', true],
            ['Credit Card', 'credit_card', false],
            ['Stripe', 'stripe', false],
            ['PayPal', 'paypal', false],
            ['Manual Payment', 'manual', true],
        ];

        foreach ($methods as $i => [$name, $slug, $enabled]) {
            DB::table('payment_methods')->insert([
                'name' => $name, 'slug' => $slug, 'is_enabled' => $enabled, 'sort_order' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
