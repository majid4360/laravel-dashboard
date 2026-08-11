<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            'allow_multiple' => '0',        // 0 = only one open, 1 = multiple
            'first_item_open' => '0',       // 0 = all collapsed, 1 = first open
            'icon_style' => 'plus',         // plus, chevron, arrow
            'animation_speed' => 'normal',  // fast, normal, slow
            'style' => 'default',           // default, bordered, filled, minimal, card
            'enable_search' => '1',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('faq_settings')->insert([
                'key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_settings');
    }
};
