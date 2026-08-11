<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_status')->nullable();
            $table->string('warehouse')->nullable();
            $table->string('picker')->nullable();
            $table->string('packing_employee')->nullable();
            $table->string('quality_checker')->nullable();
            $table->string('shipment_number')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->string('delivery_otp')->nullable();
            $table->decimal('package_weight', 10, 2)->nullable();
            $table->string('package_dimensions')->nullable();
            $table->decimal('delivery_cost', 12, 2)->nullable();
            $table->text('shipping_notes')->nullable();
            $table->string('currency')->default('USD');
            $table->string('placed_via')->default('web'); // web, mobile, pos
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->json('fraud_flags')->nullable();
            $table->string('checkout_key', 64)->unique()->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->index('shipping_status');
            $table->index('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['shipping_status']);
            $table->dropIndex(['payment_method']);
            $table->dropColumn([
                'shipping_status', 'warehouse', 'picker', 'packing_employee', 'quality_checker',
                'shipment_number', 'driver_name', 'driver_phone', 'vehicle_number', 'delivery_otp',
                'package_weight', 'package_dimensions', 'delivery_cost', 'shipping_notes',
                'currency', 'placed_via', 'ip_address', 'user_agent', 'is_flagged', 'fraud_flags',
                'checkout_key', 'cancelled_at',
            ]);
        });
    }
};
