<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appearance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            'favicon' => null,
            'favicon_retina' => null,
            'logo' => null,
            'notif_bar_image' => null,
            'notif_bar_link' => null,
            'notif_bar_sticky' => '0',
            'notif_bar_first_page_only' => '0',
            'notif_bar_desktop_only' => '0',
            'primary_color' => '#4f46e5',
            'secondary_color' => '#7c3aed',
            'background_image' => null,
            'background_color' => '#f9fafb',
            'link_color' => '#4f46e5',
            'default_image' => null,
        ];

        foreach ($defaults as $key => $value) {
            DB::table('appearance_settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appearance_settings');
    }
};
