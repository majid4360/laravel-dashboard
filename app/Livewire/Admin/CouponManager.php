<?php

namespace App\Livewire\Admin;

use App\Models\Coupon;
use Livewire\Component;
use Livewire\WithPagination;

class CouponManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $editingId = null;
    public string $code = '';
    public string $description = '';
    public string $discount_type = 'percentage';
    public ?string $amount = null;
    public ?string $min_purchase = null;
    public ?string $max_purchase = null;
    public int $usage_limit = 0;
    public int $usage_per_customer = 0;
    public ?string $start_date = null;
    public ?string $expiry_date = null;
    public bool $is_active = true;
    public bool $stackable = false;
    public array $restrictions = [];

    protected $rules = [
        'code' => 'required|string|max:50',
        'discount_type' => 'required|in:percentage,fixed,free_shipping',
        'amount' => 'nullable|numeric|min:0',
        'min_purchase' => 'nullable|numeric|min:0',
        'max_purchase' => 'nullable|numeric|min:0',
        'start_date' => 'nullable|date',
        'expiry_date' => 'nullable|date|after_or_equal:start_date',
    ];

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1;
        $this->code = Coupon::generateCode(8);
    }

    public function edit(int $id): void
    {
        $c = Coupon::findOrFail($id);
        $this->editingId = $id;
        $this->code = $c->code;
        $this->description = $c->description ?? '';
        $this->discount_type = $c->discount_type;
        $this->amount = $c->amount !== null ? (string) $c->amount : null;
        $this->min_purchase = $c->min_purchase !== null ? (string) $c->min_purchase : null;
        $this->max_purchase = $c->max_purchase !== null ? (string) $c->max_purchase : null;
        $this->usage_limit = $c->usage_limit;
        $this->usage_per_customer = $c->usage_per_customer;
        $this->start_date = $c->start_date?->toDateString();
        $this->expiry_date = $c->expiry_date?->toDateString();
        $this->is_active = $c->is_active;
        $this->stackable = $c->stackable;
        $this->restrictions = $c->restrictions ?? [];
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->code = '';
        $this->description = '';
        $this->discount_type = 'percentage';
        $this->amount = null;
        $this->min_purchase = null;
        $this->max_purchase = null;
        $this->usage_limit = 0;
        $this->usage_per_customer = 0;
        $this->start_date = null;
        $this->expiry_date = null;
        $this->is_active = true;
        $this->stackable = false;
        $this->restrictions = [];
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'code' => strtoupper($this->code),
            'description' => $this->description,
            'discount_type' => $this->discount_type,
            'amount' => $this->amount !== '' ? $this->amount : 0,
            'min_purchase' => $this->min_purchase !== '' ? $this->min_purchase : null,
            'max_purchase' => $this->max_purchase !== '' ? $this->max_purchase : null,
            'usage_limit' => $this->usage_limit,
            'usage_per_customer' => $this->usage_per_customer,
            'start_date' => $this->start_date,
            'expiry_date' => $this->expiry_date,
            'is_active' => $this->is_active,
            'stackable' => $this->stackable,
            'restrictions' => $this->restrictions,
        ];

        if ($this->editingId === -1) {
            Coupon::create($data);
            session()->flash('message', 'Coupon created.');
        } else {
            Coupon::findOrFail($this->editingId)->update($data);
            session()->flash('message', 'Coupon updated.');
        }
        $this->cancel();
    }

    public function toggleActive(int $id): void
    {
        $c = Coupon::findOrFail($id);
        $c->update(['is_active' => !$c->is_active]);
    }

    public function delete(int $id): void
    {
        Coupon::findOrFail($id)->delete();
        session()->flash('message', 'Coupon deleted.');
    }

    public function render()
    {
        $coupons = Coupon::where('code', 'like', '%' . $this->search . '%')->latest()->paginate(15);
        return view('livewire.admin.coupon-manager', compact('coupons'));
    }
}
