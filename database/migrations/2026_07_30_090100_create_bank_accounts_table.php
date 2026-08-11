<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('cart_number')->nullable();
            $table->string('terminal_id')->nullable();
            $table->string('gate_number')->nullable();
            $table->string('user_name')->nullable();
            $table->string('password')->nullable();
            $table->boolean('compute_to_irr')->default(true);
            $table->boolean('direct_redirect')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
