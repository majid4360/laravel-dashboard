<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('popups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('button_text')->nullable();
            $table->string('button_url')->nullable();
            $table->string('image')->nullable();
            $table->string('style')->default('information'); // advertisement, empty, information, exit_website, contact_form
            $table->string('status')->default('active'); // active, inactive

            // trigger conditions
            $table->string('trigger_type')->default('on_load'); // on_load, on_scroll, on_exit, after_time
            $table->unsignedInteger('trigger_delay')->default(0); // seconds for on_load / after_time
            $table->string('scroll_direction')->nullable(); // up, down
            $table->unsignedInteger('scroll_percent')->default(50); // 0-100
            $table->unsignedInteger('session_time')->default(0); // minutes before showing again
            $table->unsignedInteger('display_limit')->default(0); // 0 = unlimited

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popups');
    }
};
