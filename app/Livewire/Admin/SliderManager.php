<?php

namespace App\Livewire\Admin;

use App\Models\Slider;
use Livewire\Component;
use Livewire\WithPagination;

class SliderManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?Slider $editing = null;
    public string $name = '';
    public string $description = '';
    public string $status = 'active';
    public bool $show_on_desktop = true;
    public bool $show_on_mobile = true;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'status' => 'required|in:active,inactive',
        'show_on_desktop' => 'boolean',
        'show_on_mobile' => 'boolean',
    ];

    public function createNew(): void
    {
        $this->cancel();
        $this->editing = new Slider();
    }

    public function edit(int $id): void
    {
        $this->editing = Slider::findOrFail($id);
        $this->name = $this->editing->name;
        $this->description = $this->editing->description ?? '';
        $this->status = $this->editing->status;
        $this->show_on_desktop = $this->editing->show_on_desktop;
        $this->show_on_mobile = $this->editing->show_on_mobile;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->name = '';
        $this->description = '';
        $this->status = 'active';
        $this->show_on_desktop = true;
        $this->show_on_mobile = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'show_on_desktop' => $this->show_on_desktop,
            'show_on_mobile' => $this->show_on_mobile,
        ];

        if ($this->editing && $this->editing->exists) {
            $this->editing->update($data);
            session()->flash('message', 'Slider updated.');
        } else {
            Slider::create($data);
            session()->flash('message', 'Slider created.');
        }

        $this->cancel();
    }

    public function delete(int $id): void
    {
        Slider::findOrFail($id)->delete();
        session()->flash('message', 'Slider deleted.');
    }

    public function render()
    {
        $sliders = Slider::withCount('slides')
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.admin.slider-manager', compact('sliders'));
    }
}
