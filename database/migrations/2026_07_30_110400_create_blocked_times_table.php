<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_times', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date')->nullable(); // specific date
            $table->unsignedTinyInteger('day_of_week')->nullable(); // recurring weekly (0-6)
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();

            $table->index(['date', 'is_recurring']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_times');
    }
};
