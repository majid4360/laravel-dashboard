<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentService;
use App\Models\Service;
use Livewire\Component;

class AppointmentServiceAdd extends Component
{
    public string $name = '';
    public string $description = '';
    public int $duration = 30;
    public ?string $price = null;
    public string $color = '#6366f1';
    public int $buffer_before = 0;
    public int $buffer_after = 0;
    public bool $is_active = true;
    public ?int $fromServiceId = null;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'duration' => 'required|integer|min:5|max:600',
        'price' => 'nullable|numeric|min:0',
        'color' => 'required|string',
        'buffer_before' => 'nullable|integer|min:0',
        'buffer_after' => 'nullable|integer|min:0',
    ];

    public function mount(?int $from = null): void
    {
        if ($from) {
            $source = Service::find($from);
            if ($source) {
                $this->fromServiceId = $source->id;
                $this->name = $source->name;
                $this->price = $source->fee !== null ? (string) $source->fee : null;
                $this->description = $source->description ?? '';
            }
        }
    }

    public function save(): void
    {
        $this->validate();

        $maxOrder = AppointmentService::max('sort_order') ?? 0;
        AppointmentService::create([
            'name' => $this->name,
            'description' => $this->description,
            'duration' => $this->duration,
            'price' => $this->price !== '' ? $this->price : null,
            'color' => $this->color,
            'buffer_before' => $this->buffer_before,
            'buffer_after' => $this->buffer_after,
            'is_active' => $this->is_active,
            'sort_order' => $maxOrder + 1,
        ]);

        auth()->user()?->logActivity('appointment_service_created', "Created appointment service: {$this->name}");
        session()->flash('message', 'Appointment service created.');
        $this->redirectRoute('appointments.services');
    }

    public function render()
    {
        return view('livewire.admin.appointment-service-add');
    }
}
