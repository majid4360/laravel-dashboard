<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = [
            // Footer
            'footer_style' => '1',
            'footer_logo' => null,
            'footer_services' => json_encode([]),
            'footer_show_watched_products' => '0',
            'footer_back_to_top' => '1',
            'footer_subscription' => '1',
            'footer_copyright' => '© {{ year }} Your Company. All rights reserved.',
            // Shop Info
            'shop_open_description' => 'We are open every day of the week.',
            'shop_hours' => json_encode([
                ['day' => 'Monday', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
                ['day' => 'Tuesday', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
                ['day' => 'Wednesday', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
                ['day' => 'Thursday', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
                ['day' => 'Friday', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
                ['day' => 'Saturday', 'open' => '10:00', 'close' => '16:00', 'closed' => true],
                ['day' => 'Sunday', 'open' => '10:00', 'close' => '16:00', 'closed' => true],
            ]),
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'footer_style', 'footer_logo', 'footer_services', 'footer_show_watched_products',
            'footer_back_to_top', 'footer_subscription', 'footer_copyright',
            'shop_open_description', 'shop_hours',
        ])->delete();
    }
};
