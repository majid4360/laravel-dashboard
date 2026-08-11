<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class RecentUsers extends Component
{
    use WithPagination;

    public string $search = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    // Inline edit state
    public ?int $editingId = null;
    public string $editName = '';
    public string $editEmail = '';
    public string $editRole = '';

    protected $queryString = ['search', 'sortField', 'sortDirection'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function sortBy(string $field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function editUser(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $id;
        $this->editName = $user->name;
        $this->editEmail = $user->email;
        $this->editRole = (string) ($user->role_id ?? '');
    }

    public function saveUser(): void
    {
        $this->validate([
            'editName' => 'required|string|max:255',
            'editEmail' => 'required|email|max:255',
        ]);

        User::findOrFail($this->editingId)->update([
            'name' => $this->editName,
            'email' => $this->editEmail,
            'role_id' => $this->editRole ?: null,
        ]);

        $this->editingId = null;
        session()->flash('message', 'User updated.');
    }

    public function render()
    {
        $users = User::with('role')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orWhere('email', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(10);

        $roles = \App\Models\Role::orderBy('name')->get();
        return view('livewire.admin.recent-users', compact('users', 'roles'));
    }
}
