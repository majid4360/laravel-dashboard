<?php

namespace App\Livewire\Admin;

use App\Models\Ticket;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class TicketManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterPriority = '';

    protected $queryString = ['search', 'filterStatus', 'filterPriority'];

    public function assignTo(int $id, ?int $userId): void
    {
        Ticket::findOrFail($id)->update(['assigned_to' => $userId ?: null]);
    }

    public function updateStatus(int $id, string $status): void
    {
        Ticket::findOrFail($id)->update(['status' => $status]);
    }

    public function render()
    {
        $query = Ticket::with('assignedTo');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('subject', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('request', 'like', '%' . $this->search . '%');
            });
        }
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterPriority) {
            $query->where('priority', $this->filterPriority);
        }

        $tickets = $query->latest()->paginate(15);
        $users = User::orderBy('name')->get();

        return view('livewire.admin.ticket-manager', compact('tickets', 'users'));
    }
}
