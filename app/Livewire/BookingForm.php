<?php

namespace App\Livewire;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentSetting;
use App\Models\Customer;
use App\Services\AppointmentAvailability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BookingForm extends Component
{
    public ?int $service_id = null;
    public ?string $date = null;
    public ?string $time = null;
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $notes = '';

    public array $availableSlots = [];
    public ?array $bookedAppointment = null;

    protected $rules = [
        'service_id' => 'required|exists:appointment_services,id',
        'date' => 'required|date',
        'time' => 'required',
        'name' => 'required|string|max:255',
        'phone' => 'nullable|string|max:50',
        'email' => 'nullable|email|max:255',
        'notes' => 'nullable|string|max:5000',
    ];

    protected $messages = [
        'service_id.required' => 'Please select a service.',
        'date.required' => 'Please select a date.',
        'time.required' => 'Please select a time slot.',
        'name.required' => 'Please enter your full name.',
    ];

    public function updatedServiceId(): void
    {
        $this->date = null;
        $this->time = null;
        $this->availableSlots = [];
    }

    public function updatedDate(): void
    {
        $this->time = null;
        $this->loadSlots();
    }

    public function loadSlots(): void
    {
        if (!$this->service_id || !$this->date) {
            $this->availableSlots = [];
            return;
        }
        $service = AppointmentService::findOrFail($this->service_id);
        $availability = new AppointmentAvailability();
        $this->availableSlots = array_map(
            fn (Carbon $slot) => $slot->format('H:i'),
            $availability->availableSlots($service, Carbon::parse($this->date))
        );
    }

    public function submit()
    {
        $this->validate();

        // At least one contact method
        if (empty($this->phone) && empty($this->email)) {
            $this->addError('phone', 'Please provide a phone number or email.');
            $this->addError('email', 'Please provide a phone number or email.');
            return;
        }

        $service = AppointmentService::findOrFail($this->service_id);
        $startsAt = Carbon::parse($this->date . ' ' . $this->time);
        $duration = $service->duration + $service->buffer_before + $service->buffer_after;
        $endsAt = $startsAt->copy()->addMinutes($duration);

        $availability = new AppointmentAvailability();
        if (!$availability->isSlotAvailable($service, $startsAt)) {
            $this->addError('time', 'This time slot is no longer available. Please choose another.');
            $this->loadSlots();
            return;
        }

        $settings = AppointmentSetting::allSettings();

        $appointment = DB::transaction(function () use ($service, $startsAt, $endsAt, $settings) {
            $customer = Customer::firstOrCreate(
                array_filter(['phone' => $this->phone ?: null, 'email' => $this->email ?: null]),
                [
                    'name' => $this->name,
                    'phone' => $this->phone ?: null,
                    'email' => $this->email ?: null,
                    'notes' => $this->notes ?: null,
                ]
            );

            $status = ($settings['auto_confirm'] ?? '0') === '1' ? 'confirmed' : 'pending';

            return Appointment::create([
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $status,
                'notes' => $this->notes ?: null,
            ]);
        });

        auth()->user()?->logActivity('appointment_booked', "Appointment {$appointment->reference_number} booked");

        $this->bookedAppointment = [
            'reference' => $appointment->reference_number,
            'service' => $service->name,
            'date' => $startsAt->format('F j, Y'),
            'time' => $startsAt->format('g:i A'),
            'status' => $appointment->status,
        ];
    }

    public function render()
    {
        $services = AppointmentService::where('is_active', true)->orderBy('sort_order')->get();
        $availability = new AppointmentAvailability();

        $calendarDays = $this->buildCalendarDays($availability);

        return view('livewire.booking-form', compact('services', 'calendarDays'));
    }

    private function buildCalendarDays(AppointmentAvailability $availability): array
    {
        $settings = AppointmentSetting::allSettings();
        $interval = (int) ($settings['appointment_interval'] ?? 30);
        $maxFuture = (int) ($settings['max_future_booking_days'] ?? 90);
        $minNotice = (int) ($settings['min_booking_notice'] ?? 120);

        $start = now()->startOfDay();
        $days = [];

        for ($i = 0; $i <= $maxFuture; $i++) {
            $day = $start->copy()->addDays($i);
            $open = true;
            $reason = null;

            if ($day->lt(now()->copy()->addMinutes($minNotice)->startOfDay())) {
                $open = false;
                $reason = 'past';
            } elseif ($availability->isHoliday($day)) {
                $open = false;
                $reason = 'holiday';
            } else {
                $workingHour = \App\Models\WorkingHour::where('day_of_week', $day->dayOfWeek)->first();
                if (!$workingHour || !$workingHour->is_open) {
                    $open = false;
                    $reason = 'closed';
                }
            }

            // Count bookings for the day
            $dayBookings = Appointment::whereDate('starts_at', $day->toDateString())
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->count();

            $days[] = [
                'date' => $day->toDateString(),
                'day_num' => $day->day,
                'month' => $day->format('M'),
                'weekday' => $day->format('D'),
                'available' => $open && $dayBookings < (int) ($settings['max_bookings_per_day'] ?? 50),
                'open' => $open,
                'reason' => $reason,
                'booked' => $dayBookings >= (int) ($settings['max_bookings_per_day'] ?? 50),
            ];
        }

        return $days;
    }
}

