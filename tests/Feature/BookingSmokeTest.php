<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_page_renders(): void
    {
        $role = Role::create(['name' => 'Super', 'slug' => 'super-admin', 'is_super_admin' => true]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));

        $this->get('/book')->assertOk();
    }

    public function test_booking_form_renders_with_services(): void
    {
        Livewire::test(\App\Livewire\BookingForm::class)
            ->assertStatus(200);
    }

    public function test_submit_without_data_shows_validation(): void
    {
        Livewire::test(\App\Livewire\BookingForm::class)
            ->call('submit')
            ->assertHasErrors(['service_id', 'date', 'time', 'name']);
    }

    public function test_successful_booking_creates_appointment(): void
    {
        $service = \App\Models\AppointmentService::create([
            'name' => 'Haircut', 'duration' => 30, 'price' => 30,
            'buffer_before' => 0, 'buffer_after' => 0, 'is_active' => true, 'sort_order' => 1,
        ]);

        // Ensure today's working hour is open (use existing seeded row)
        \App\Models\WorkingHour::updateOrCreate(
            ['day_of_week' => now()->dayOfWeek],
            ['is_open' => true, 'open_time' => '09:00', 'close_time' => '17:00']
        );

        $tomorrow = now()->addDays(3)->startOfHour()->addHour(10);

        Livewire::test(\App\Livewire\BookingForm::class)
            ->set('service_id', $service->id)
            ->set('date', $tomorrow->toDateString())
            ->call('loadSlots')
            ->assertDontSeeLivewire('time', 'error')
            ->set('time', $tomorrow->format('H:i'))
            ->set('name', 'Test User')
            ->set('phone', '123456')
            ->set('email', 'test@example.com')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'service_id' => $service->id,
            'status' => 'pending',
        ]);
    }
}
