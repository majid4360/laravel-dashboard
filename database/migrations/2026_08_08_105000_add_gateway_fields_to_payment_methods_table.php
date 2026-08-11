<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('type')->default('manual')->after('slug');
            $table->text('description')->nullable()->after('instructions');
            $table->boolean('toman_to_rial')->default(false)->after('additional_fee');
            $table->boolean('direct_redirect')->default(false)->after('toman_to_rial');
            $table->decimal('min_amount', 12, 2)->nullable()->after('direct_redirect');
            $table->decimal('max_amount', 12, 2)->nullable()->after('min_amount');
            $table->string('callback_url')->nullable()->after('max_amount');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'description', 'toman_to_rial', 'direct_redirect', 'min_amount', 'max_amount', 'callback_url']);
        });
    }
};
