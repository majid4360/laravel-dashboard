<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('color')->default('#6b7280');
            $table->boolean('email_template')->default(false);
            $table->boolean('notification_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $statuses = [
            ['Pending', 'pending', '#f59e0b'],
            ['Awaiting Payment', 'awaiting_payment', '#eab308'],
            ['Paid', 'paid', '#10b981'],
            ['Processing', 'processing', '#3b82f6'],
            ['Packed', 'packed', '#8b5cf6'],
            ['Ready for Shipment', 'ready_for_shipment', '#6366f1'],
            ['Shipped', 'shipped', '#06b6d4'],
            ['Out for Delivery', 'out_for_delivery', '#14b8a6'],
            ['Delivered', 'delivered', '#22c55e'],
            ['Completed', 'completed', '#16a34a'],
            ['Cancelled', 'cancelled', '#ef4444'],
            ['Returned', 'returned', '#f97316'],
            ['Refunded', 'refunded', '#dc2626'],
            ['Failed', 'failed', '#991b1b'],
        ];

        foreach ($statuses as $i => [$name, $slug, $color]) {
            DB::table('order_statuses')->insert([
                'name' => $name, 'slug' => $slug, 'color' => $color, 'sort_order' => $i, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_statuses');
    }
};
