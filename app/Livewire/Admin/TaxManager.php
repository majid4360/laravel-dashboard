<?php

namespace App\Livewire\Admin;

use App\Models\Tax;
use Livewire\Component;

class TaxManager extends Component
{
    use \Livewire\WithPagination;

    public ?int $editingId = null;
    public string $name = '';
    public string $class = 'standard';
    public string $country = '';
    public string $province = '';
    public ?string $rate = null;
    public bool $is_active = true;

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1;
    }

    public function edit(int $id): void
    {
        $t = Tax::findOrFail($id);
        $this->editingId = $id;
        $this->name = $t->name;
        $this->class = $t->class;
        $this->country = $t->country ?? '';
        $this->province = $t->province ?? '';
        $this->rate = $t->rate !== null ? (string) $t->rate : null;
        $this->is_active = $t->is_active;
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->class = 'standard';
        $this->country = '';
        $this->province = '';
        $this->rate = null;
        $this->is_active = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'rate' => 'required|numeric|min:0|max:100',
        ]);

        $data = ['name' => $this->name, 'class' => $this->class, 'country' => $this->country ?: null, 'province' => $this->province ?: null, 'rate' => $this->rate, 'is_active' => $this->is_active];

        if ($this->editingId === -1) {
            Tax::create($data);
            session()->flash('message', 'Tax rate created.');
        } else {
            Tax::findOrFail($this->editingId)->update($data);
            session()->flash('message', 'Tax rate updated.');
        }
        $this->cancel();
    }

    public function delete(int $id): void
    {
        Tax::findOrFail($id)->delete();
        session()->flash('message', 'Tax rate deleted.');
    }

    public function render()
    {
        $taxes = Tax::orderBy('country')->orderBy('name')->paginate(15);
        return view('livewire.admin.tax-manager', compact('taxes'));
    }
}
