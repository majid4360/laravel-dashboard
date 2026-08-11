<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('type')->default('custom'); // custom, route, category, product, brand, divider, heading, html
            $table->string('url')->nullable();
            $table->string('icon')->nullable();
            $table->string('badge')->nullable();
            $table->string('permission')->nullable();
            $table->string('visibility')->nullable(); // guest, auth, role:admin...
            $table->string('css_class')->nullable();
            $table->string('target')->nullable(); // _blank
            $table->json('settings')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
