<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_group_id')->constrained()->cascadeOnDelete();
            $table->string('assignable_type');
            $table->unsignedBigInteger('assignable_id');
            $table->timestamps();

            $table->index(['assignable_type', 'assignable_id']);
            $table->unique(['faq_group_id', 'assignable_type', 'assignable_id'], 'faq_assign_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_assignments');
    }
};
