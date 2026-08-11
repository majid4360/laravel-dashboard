<?php

namespace App\Livewire\Admin;

use App\Models\Task;
use App\Models\User;
use Livewire\Component;

class TaskBoard extends Component
{
    public string $newTitle = '';
    public string $newDescription = '';
    public string $newPriority = 'medium';
    public string $newTag = '';
    public ?string $newDueDate = null;
    public ?int $newAssigneeId = null;

    // edit
    public ?int $editId = null;
    public string $editTitle = '';
    public string $editDescription = '';
    public string $editPriority = 'medium';
    public string $editTag = '';
    public ?string $editDueDate = null;
    public ?int $editAssigneeId = null;
    public string $editStatus = 'todo';

    protected function rules(): array
    {
        return [
            'newTitle' => 'required|string|max:255',
            'newDescription' => 'nullable|string|max:5000',
            'newPriority' => 'required|in:low,medium,high',
            'newTag' => 'nullable|string|max:100',
            'newDueDate' => 'nullable|date',
            'newAssigneeId' => 'nullable|exists:users,id',
            'editTitle' => 'required|string|max:255',
            'editDescription' => 'nullable|string|max:5000',
            'editPriority' => 'required|in:low,medium,high',
            'editTag' => 'nullable|string|max:100',
            'editDueDate' => 'nullable|date',
            'editAssigneeId' => 'nullable|exists:users,id',
        ];
    }

    public function createTask()
    {
        $this->validateOnly('newTitle');
        $this->validateOnly('newDescription');
        $this->validateOnly('newPriority');
        $this->validateOnly('newTag');
        $this->validateOnly('newDueDate');
        $this->validateOnly('newAssigneeId');

        $maxOrder = Task::where('status', 'todo')->max('sort_order') ?? 0;

        Task::create([
            'title' => $this->newTitle,
            'description' => $this->newDescription,
            'status' => 'todo',
            'priority' => $this->newPriority,
            'tag' => $this->newTag,
            'tag_color' => $this->resolveTagColor($this->newTag),
            'due_date' => $this->newDueDate,
            'sort_order' => $maxOrder + 1,
            'user_id' => auth()->id(),
            'assignee_id' => $this->newAssigneeId,
        ]);

        auth()->user()?->logActivity('task_created', "Created task: {$this->newTitle}");

        $this->reset(['newTitle', 'newDescription', 'newPriority', 'newTag', 'newDueDate', 'newAssigneeId']);
    }

    public function startEdit(int $id): void
    {
        $task = Task::findOrFail($id);
        $this->editId = $task->id;
        $this->editTitle = $task->title;
        $this->editDescription = $task->description ?? '';
        $this->editPriority = $task->priority;
        $this->editTag = $task->tag ?? '';
        $this->editDueDate = $task->due_date?->format('Y-m-d');
        $this->editAssigneeId = $task->assignee_id;
        $this->editStatus = $task->status;
        $this->dispatch('open-edit-modal');
    }

    public function updateTask()
    {
        $this->validateOnly('editTitle');

        $task = Task::findOrFail($this->editId);
        $task->update([
            'title' => $this->editTitle,
            'description' => $this->editDescription,
            'priority' => $this->editPriority,
            'tag' => $this->editTag ?: null,
            'tag_color' => $this->editTag ? $this->resolveTagColor($this->editTag) : null,
            'due_date' => $this->editDueDate,
            'assignee_id' => $this->editAssigneeId,
        ]);

        $this->cancelEdit();
    }

    public function cancelEdit(): void
    {
        $this->editId = null;
        $this->editTitle = '';
        $this->editDescription = '';
        $this->editPriority = 'medium';
        $this->editTag = '';
        $this->editDueDate = null;
        $this->editAssigneeId = null;
        $this->editStatus = 'todo';
    }

    public function updateStatus(int $id, string $status)
    {
        $task = Task::findOrFail($id);
        $maxOrder = Task::where('status', $status)->max('sort_order') ?? 0;
        $task->update(['status' => $status, 'sort_order' => $maxOrder + 1]);
    }

    public function deleteTask(int $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();
    }

    private function resolveTagColor(string $tag): string
    {
        return match ($tag) {
            'Marketing' => 'brand',
            'Dev', 'Development' => 'gray',
            'Template' => 'success',
            'Design' => 'orange',
            default => 'brand',
        };
    }

    public function render()
    {
        $todoTasks = Task::where('status', 'todo')->orderBy('sort_order')->get();
        $inProgressTasks = Task::where('status', 'in_progress')->orderBy('sort_order')->get();
        $completedTasks = Task::where('status', 'completed')->orderBy('sort_order')->get();
        $users = User::orderBy('name')->get();

        return view('livewire.admin.task-board', compact('todoTasks', 'inProgressTasks', 'completedTasks', 'users'));
    }
}
