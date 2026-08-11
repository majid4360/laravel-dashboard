<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\ReturnOrder;
use Livewire\Component;
use Livewire\WithPagination;

class ReturnManager extends Component
{
    use WithPagination;

    public string $filterStatus = '';
    public ?int $viewingId = null;
    public string $adminNote = '';
    public string $status = 'requested';
    public string $refundType = 'refund';
    public ?string $refundAmount = null;

    public function viewReturn(int $id): void
    {
        $r = ReturnOrder::with('order', 'customer')->findOrFail($id);
        $this->viewingId = $id;
        $this->adminNote = $r->admin_note ?? '';
        $this->status = $r->status;
        $this->refundType = $r->refund_type ?? 'refund';
        $this->refundAmount = $r->refund_amount > 0 ? (string) $r->refund_amount : null;
    }

    public function closeReturn(): void
    {
        $this->viewingId = null;
    }

    public function updateReturn(): void
    {
        $r = ReturnOrder::findOrFail($this->viewingId);
        $r->update([
            'status' => $this->status,
            'admin_note' => $this->adminNote,
            'refund_type' => $this->refundType,
            'refund_amount' => $this->refundAmount !== '' ? $this->refundAmount : 0,
        ]);
        if (in_array($this->status, ['refunded', 'approved'])) {
            $r->order()->update(['payment_status' => 'refunded']);
        }
        auth()->user()?->logActivity('return_updated', "Return #{$r->id} -> {$this->status}");
        session()->flash('message', 'Return updated.');
        $this->viewReturn($this->viewingId);
    }

    public function render()
    {
        $returns = ReturnOrder::with('order', 'customer')
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        $viewing = $this->viewingId ? ReturnOrder::with('order', 'customer')->find($this->viewingId) : null;

        return view('livewire.admin.return-manager', compact('returns', 'viewing'));
    }
}
