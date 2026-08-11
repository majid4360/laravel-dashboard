<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Customer;
use App\Services\AppointmentAvailability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AppointmentCalendar extends Component
{
    public string $view = 'month'; // day, week, month, agenda
    public string $currentDate;
    public ?int $viewingId = null;
    public array $filters = [];

    // manual creation
    public array $manualForm = [];

    protected $rules = [
        'manualForm.customer_name' => 'required|string|max:255',
        'manualForm.phone' => 'nullable|string|max:50',
        'manualForm.email' => 'nullable|email|max:255',
        'manualForm.service_id' => 'required|exists:appointment_services,id',
        'manualForm.date' => 'required|date',
        'manualForm.time' => 'required',
        'manualForm.notes' => 'nullable|string|max:5000',
        'manualForm.status' => 'required|in:pending,confirmed,completed,cancelled,no_show,rescheduled',
    ];

    public function mount(): void
    {
        $this->currentDate = now()->toDateString();
    }

    public function setView(string $view): void
    {
        $this->view = $view;
    }

    public function prev(): void
    {
        $this->currentDate = match ($this->view) {
            'day' => Carbon::parse($this->currentDate)->subDay()->toDateString(),
            'week' => Carbon::parse($this->currentDate)->subWeek()->toDateString(),
            default => Carbon::parse($this->currentDate)->subMonth()->toDateString(),
        };
    }

    public function next(): void
    {
        $this->currentDate = match ($this->view) {
            'day' => Carbon::parse($this->currentDate)->addDay()->toDateString(),
            'week' => Carbon::parse($this->currentDate)->addWeek()->toDateString(),
            default => Carbon::parse($this->currentDate)->addMonth()->toDateString(),
        };
    }

    public function today(): void
    {
        $this->currentDate = now()->toDateString();
    }

    public function viewAppointment(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeAppointment(): void
    {
        $this->viewingId = null;
    }

    public function updateStatus(int $id, string $status): void
    {
        $appt = Appointment::findOrFail($id);
        $appt->update(['status' => $status]);
        auth()->user()?->logActivity('appointment_status', "{$appt->reference_number} set to {$status}");
    }

    public function deleteAppointment(int $id): void
    {
        $appt = Appointment::findOrFail($id);
        $appt->delete();
        $this->viewingId = null;
        session()->flash('message', 'Appointment deleted.');
    }

    public function prepareManual(): void
    {
        $this->manualForm = [
            'customer_name' => '',
            'phone' => '',
            'email' => '',
            'service_id' => '',
            'date' => $this->currentDate,
            'time' => '09:00',
            'notes' => '',
            'status' => 'confirmed',
        ];
    }

    public function createManual(): void
    {
        $this->validate();

        $service = AppointmentService::findOrFail($this->manualForm['service_id']);
        $startsAt = Carbon::parse($this->manualForm['date'] . ' ' . $this->manualForm['time']);
        $duration = $service->duration + $service->buffer_before + $service->buffer_after;
        $endsAt = $startsAt->copy()->addMinutes($duration);

        $availability = new AppointmentAvailability();
        if (!$availability->isSlotAvailable($service, $startsAt)) {
            $this->addError('manualForm.time', 'This slot is not available (conflict, closed, or booked).');
            return;
        }

        DB::transaction(function () use ($startsAt, $endsAt, $service) {
            $customer = Customer::firstOrCreate(
                array_filter(['phone' => $this->manualForm['phone'] ?: null, 'email' => $this->manualForm['email'] ?: null]),
                [
                    'name' => $this->manualForm['customer_name'],
                    'phone' => $this->manualForm['phone'] ?: null,
                    'email' => $this->manualForm['email'] ?: null,
                ]
            );

            Appointment::create([
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $this->manualForm['status'],
                'notes' => $this->manualForm['notes'] ?: null,
            ]);
        });

        $this->manualForm = [];
        session()->flash('message', 'Appointment created.');
    }

    public function render()
    {
        $appointments = Appointment::with(['customer', 'service'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('starts_at');

        $services = AppointmentService::where('is_active', true)->orderBy('sort_order')->get();

        switch ($this->view) {
            case 'day':
                $appointments->whereDate('starts_at', $this->currentDate);
                break;
            case 'week':
                $start = Carbon::parse($this->currentDate)->startOfWeek();
                $end = $start->copy()->endOfWeek();
                $appointments->whereBetween('starts_at', [$start, $end]);
                break;
            case 'agenda':
                $appointments->where('starts_at', '>=', now()->subDay());
                break;
            default: // month
                $start = Carbon::parse($this->currentDate)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $appointments->whereBetween('starts_at', [$start, $end]);
        }

        $appointments = $appointments->get();
        $viewing = $this->viewingId ? Appointment::with(['customer', 'service'])->find($this->viewingId) : null;

        return view('livewire.admin.appointment-calendar', compact('appointments', 'services', 'viewing'));
    }
}
