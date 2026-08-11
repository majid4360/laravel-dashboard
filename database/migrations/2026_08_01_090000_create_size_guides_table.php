<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_guides', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gender')->default('unisex'); // unisex, men, women, kids, girls, boys
            $table->string('region')->default('international'); // international, us, eu, uk, asia, australia
            $table->string('default_unit')->default('cm'); // cm, in, mm
            $table->string('fit_type')->nullable(); // slim, regular, relaxed, oversized
            $table->string('stretch_level')->nullable(); // none, low, medium, high
            $table->text('model_information')->nullable();
            $table->text('fabric_notes')->nullable();
            $table->text('shrinkage_notes')->nullable();
            $table->text('washing_notes')->nullable();
            $table->longText('measurement_instructions')->nullable();
            $table->string('status')->default('draft'); // active, draft
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_guides');
    }
};
