<?php

namespace App\Livewire\Admin;

use App\Models\UserActivity;
use Livewire\Component;
use Livewire\WithPagination;

class ActivityLog extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterAction = '';

    protected $queryString = ['search', 'filterAction'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = UserActivity::with('user')->latest();

        if ($this->search) {
            $query->where('description', 'like', '%' . $this->search . '%')
                ->orWhereHas('user', fn($q) => $q->where('name', 'like', '%' . $this->search . '%'));
        }

        if ($this->filterAction) {
            $query->where('action_type', $this->filterAction);
        }

        $activities = $query->paginate(15);
        $actionTypes = UserActivity::select('action_type')->distinct()->pluck('action_type');

        return view('livewire.admin.activity-log', [
            'activities' => $activities,
            'actionTypes' => $actionTypes,
        ]);
    }
}
