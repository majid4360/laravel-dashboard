<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('title')->nullable()->after('rating');
            $table->longText('content')->nullable()->after('title');
            $table->string('recommendation')->nullable()->after('content'); // recommend, not_recommend, neutral
            $table->boolean('verified_purchase')->default(false)->after('recommendation');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete()->after('customer_id');
            $table->string('status')->default('pending')->after('approved'); // pending, approved, rejected, spam, hidden, flagged
            $table->unsignedInteger('helpful_count')->default(0)->after('status');
            $table->unsignedInteger('not_helpful_count')->default(0)->after('helpful_count');
            $table->boolean('featured')->default(false)->after('not_helpful_count');

            $table->index(['status', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn([
                'title', 'content', 'recommendation', 'verified_purchase', 'order_id',
                'status', 'helpful_count', 'not_helpful_count', 'featured',
            ]);
        });
    }
};
