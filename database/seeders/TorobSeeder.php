<?php

namespace Database\Seeders;

use App\Models\TorobShopSetting;
use Illuminate\Database\Seeder;

class TorobSeeder extends Seeder
{
    public function run(): void
    {
        // Default integration state: enabled, orders sync ON, default sort/page.
        // Shops can toggle these via the admin Torob settings page.
        TorobShopSetting::updateOrCreate(
            ['id' => 1],
            [
                'integration_enabled' => true,
                'token_version' => '1',
                'page_size' => 100,
                'product_sort' => 'date_added_desc',
                'orders_sync_enabled' => true,
                'webhook_token' => '',
            ]
        );
    }
}