<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaults = [
            'business_name' => 'My Business',
            'business_phone' => '',
            'business_email' => '',
            'business_address' => '',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'currency' => '$',
            'appointment_interval' => '30', // minutes
            'max_bookings_per_day' => '50',
            'max_bookings_per_slot' => '1',
            'min_booking_notice' => '120', // minutes
            'max_future_booking_days' => '90',
            'auto_confirm' => '0',
            'require_approval' => '0',
            'max_appointments_per_customer' => '10',
            // Google
            'google_client_id' => '',
            'google_client_secret' => '',
            'google_redirect_url' => '',
            'google_calendar_id' => '',
            'google_sync_direction' => 'one_way', // one_way, two_way
            'google_connected' => '0',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('appointment_settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_settings');
    }
};
