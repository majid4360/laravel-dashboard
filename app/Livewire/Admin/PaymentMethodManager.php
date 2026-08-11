<?php

namespace App\Livewire\Admin;

use App\Models\PaymentMethod;
use Livewire\Component;

class PaymentMethodManager extends Component
{
    use \Livewire\WithPagination;

    public ?int $editingId = null;
    public string $name = '';
    public string $instructions = '';
    public bool $is_enabled = false;
    public ?string $additional_fee = null;
    public string $supported_currencies = '';
    public bool $test_mode = false;

    public function edit(int $id): void
    {
        $m = PaymentMethod::findOrFail($id);
        $this->editingId = $id;
        $this->name = $m->name;
        $this->instructions = $m->instructions ?? '';
        $this->is_enabled = $m->is_enabled;
        $this->additional_fee = $m->additional_fee !== null ? (string) $m->additional_fee : null;
        $this->supported_currencies = $m->supported_currencies ?? '';
        $this->test_mode = $m->test_mode;
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function save(): void
    {
        $method = PaymentMethod::findOrFail($this->editingId);
        $method->update([
            'instructions' => $this->instructions,
            'is_enabled' => $this->is_enabled,
            'additional_fee' => $this->additional_fee !== '' ? $this->additional_fee : 0,
            'supported_currencies' => $this->supported_currencies,
            'test_mode' => $this->test_mode,
        ]);
        $this->cancel();
        session()->flash('message', 'Payment method updated.');
    }

    public function render()
    {
        $methods = PaymentMethod::orderBy('sort_order')->get();
        return view('livewire.admin.payment-method-manager', compact('methods'));
    }
}
