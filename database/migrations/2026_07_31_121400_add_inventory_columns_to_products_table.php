<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('stock_qty', 10, 2)->default(0)->after('visibility');
            $table->decimal('reserved_stock', 10, 2)->default(0)->after('stock_qty');
            $table->unsignedInteger('sold_count')->default(0)->after('reserved_stock');
            $table->boolean('manage_stock')->default(true)->after('sold_count');
            $table->decimal('low_stock_threshold', 10, 2)->default(5)->after('manage_stock');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['stock_qty', 'reserved_stock', 'sold_count', 'manage_stock', 'low_stock_threshold']);
        });
    }
};
