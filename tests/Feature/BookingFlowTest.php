<?php

namespace Tests\Feature;

use App\Livewire\BookingForm;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentSetting;
use App\Models\Customer;
use App\Models\WorkingHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_form_creates_appointment(): void
    {
        AppointmentSetting::setValue('auto_confirm', '1');
        AppointmentSetting::setValue('appointment_interval', '30');
        AppointmentSetting::setValue('min_booking_notice', '0');
        AppointmentSetting::setValue('max_bookings_per_day', '50');
        AppointmentSetting::setValue('max_bookings_per_slot', '1');

        $service = AppointmentService::create([
            'name' => 'Haircut',
            'description' => 'Test',
            'duration' => 45,
            'price' => 30,
            'buffer_before' => 0,
            'buffer_after' => 0,
            'is_active' => true,
        ]);

        $today = now()->addDay();
        WorkingHour::updateOrCreate(
            ['day_of_week' => $today->dayOfWeek],
            ['is_open' => true, 'open_time' => '09:00', 'close_time' => '17:00']
        );

        $component = Livewire::test(BookingForm::class)
            ->set('service_id', $service->id)
            ->set('date', $today->toDateString());

        $this->assertNotEmpty($component->get('availableSlots'), 'No slots generated');

        $component->set('time', $component->get('availableSlots')[0])
            ->set('name', 'Jane Doe')
            ->set('email', 'jane@example.com')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'customer_id' => Customer::where('email', 'jane@example.com')->first()->id,
            'service_id' => $service->id,
            'status' => 'confirmed',
        ]);

        $appt = Appointment::first();
        $this->assertNotNull($appt->reference_number);
        $this->assertStringStartsWith('APT-', $appt->reference_number);
    }

    public function test_double_booking_is_rejected(): void
    {
        AppointmentSetting::setValue('auto_confirm', '1');
        AppointmentSetting::setValue('min_booking_notice', '0');
        AppointmentSetting::setValue('max_bookings_per_slot', '1');

        $service = AppointmentService::create([
            'name' => 'Haircut',
            'duration' => 45,
            'price' => 30,
            'buffer_before' => 0,
            'buffer_after' => 0,
            'is_active' => true,
        ]);

        $today = now()->addDay();
        WorkingHour::updateOrCreate(
            ['day_of_week' => $today->dayOfWeek],
            ['is_open' => true, 'open_time' => '09:00', 'close_time' => '17:00']
        );

        $first = Livewire::test(BookingForm::class)
            ->set('service_id', $service->id)
            ->set('date', $today->toDateString());
        $slots = $first->get('availableSlots');
        $this->assertNotEmpty($slots);

        $slot = $slots[0];
        $time = is_array($slot) ? $slot['time'] : $slot;

        Livewire::test(BookingForm::class)
            ->set('service_id', $service->id)
            ->set('date', $today->toDateString())
            ->set('time', $time)
            ->set('name', 'First User')
            ->set('email', 'first@example.com')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test(BookingForm::class)
            ->set('service_id', $service->id)
            ->set('date', $today->toDateString())
            ->set('time', $time)
            ->set('name', 'Second User')
            ->set('email', 'second@example.com')
            ->call('submit');

        $this->assertDatabaseCount('appointments', 1);
    }
}
