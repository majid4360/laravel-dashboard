<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_guide_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('row_id')->constrained('size_guide_rows')->cascadeOnDelete();
            $table->foreignId('column_id')->constrained('size_guide_columns')->cascadeOnDelete();
            $table->string('value')->nullable();
            $table->timestamps();

            $table->unique(['row_id', 'column_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_guide_values');
    }
};
