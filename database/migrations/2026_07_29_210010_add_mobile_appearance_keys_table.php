<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $mobileDefaults = [
            'mobile_menu_logo' => null,
            'mobile_background_color' => '#f9fafb',
            'mobile_background_image' => null,
            'mobile_notif_bar_image' => null,
            'mobile_notif_bar_link' => null,
            'mobile_notif_bar_sticky' => '0',
        ];

        foreach ($mobileDefaults as $key => $value) {
            DB::table('appearance_settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('appearance_settings')
            ->whereIn('key', [
                'mobile_menu_logo',
                'mobile_background_color',
                'mobile_background_image',
                'mobile_notif_bar_image',
                'mobile_notif_bar_link',
                'mobile_notif_bar_sticky',
            ])
            ->delete();
    }
};
