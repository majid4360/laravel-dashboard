<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentService;
use Livewire\Component;
use Livewire\WithPagination;

class AppointmentServiceManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public int $duration = 30;
    public ?string $price = null;
    public string $color = '#6366f1';
    public int $buffer_before = 0;
    public int $buffer_after = 0;
    public bool $is_active = true;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'duration' => 'required|integer|min:5|max:600',
        'price' => 'nullable|numeric|min:0',
        'color' => 'required|string',
        'buffer_before' => 'nullable|integer|min:0',
        'buffer_after' => 'nullable|integer|min:0',
    ];

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1; // marker for new
    }

    public function edit(int $id): void
    {
        $svc = AppointmentService::findOrFail($id);
        $this->editingId = $id;
        $this->name = $svc->name;
        $this->description = $svc->description ?? '';
        $this->duration = $svc->duration;
        $this->price = $svc->price !== null ? (string) $svc->price : null;
        $this->color = $svc->color;
        $this->buffer_before = $svc->buffer_before;
        $this->buffer_after = $svc->buffer_after;
        $this->is_active = $svc->is_active;
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->description = '';
        $this->duration = 30;
        $this->price = null;
        $this->color = '#6366f1';
        $this->buffer_before = 0;
        $this->buffer_after = 0;
        $this->is_active = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'duration' => $this->duration,
            'price' => $this->price !== '' ? $this->price : null,
            'color' => $this->color,
            'buffer_before' => $this->buffer_before,
            'buffer_after' => $this->buffer_after,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId === -1) {
            AppointmentService::create($data);
            session()->flash('message', 'Service created.');
        } else {
            AppointmentService::findOrFail($this->editingId)->update($data);
            session()->flash('message', 'Service updated.');
        }
        $this->cancel();
    }

    public function delete(int $id): void
    {
        AppointmentService::findOrFail($id)->delete();
        session()->flash('message', 'Service deleted.');
    }

    public function render()
    {
        $services = AppointmentService::where('name', 'like', '%' . $this->search . '%')
            ->orderBy('sort_order')
            ->paginate(15);
        return view('livewire.admin.appointment-service-manager', compact('services'));
    }
}
