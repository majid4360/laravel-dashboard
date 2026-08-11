<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            'store_name' => 'My Store',
            'store_address' => '',
            'store_phone' => '',
            'store_email' => '',
            'currency' => '$',
            'timezone' => 'UTC',
            'language' => 'en',
            'date_format' => 'Y-m-d',
            'weight_unit' => 'kg',
            'dimension_unit' => 'cm',
            'order_prefix' => 'ORD-',
            'invoice_prefix' => 'INV-',
            'low_stock_level' => '5',
            'out_of_stock_email' => '0',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_password' => '',
            'sender_name' => '',
            'sender_email' => '',
            'email_logo' => '',
            'email_footer' => '',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('store_settings')->insert([
                'key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
