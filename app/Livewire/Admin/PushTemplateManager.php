<?php

namespace App\Livewire\Admin;

use App\Models\PushTemplate;
use Livewire\Component;
use Livewire\WithPagination;

class PushTemplateManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public array $editing = [];
    public array $buttons = [];

    public const PRIORITIES = ['very-low' => 'Very Low', 'low' => 'Low', 'normal' => 'Normal', 'high' => 'High'];

    public function create(): void
    {
        $this->editingId = -1;
        $this->resetEditing();
    }

    public function edit(int $id): void
    {
        $template = PushTemplate::findOrFail($id);
        $this->editingId = $id;
        $this->editing = $template->toArray();
        $this->buttons = $template->action_buttons ?? [];
    }

    public function resetEditing(): void
    {
        $this->editing = [
            'name' => '', 'title' => '', 'message' => '',
            'image' => '', 'icon' => '', 'badge' => '', 'url' => '/',
            'priority' => 'normal', 'ttl' => 86400, 'variables' => [], 'is_active' => true,
        ];
        $this->buttons = [];
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function addButton(): void
    {
        $this->buttons[] = ['label' => '', 'url' => ''];
    }

    public function removeButton(int $index): void
    {
        unset($this->buttons[$index]);
        $this->buttons = array_values($this->buttons);
    }

    public function save(): void
    {
        $this->validate([
            'editing.name' => 'required|string|max:255',
            'editing.title' => 'required|string|max:255',
            'editing.message' => 'required|string',
        ]);

        $data = [
            'name' => $this->editing['name'],
            'title' => $this->editing['title'],
            'message' => $this->editing['message'],
            'image' => $this->editing['image'] ?? null,
            'icon' => $this->editing['icon'] ?? null,
            'badge' => $this->editing['badge'] ?? null,
            'url' => $this->editing['url'] ?? '/',
            'action_buttons' => array_values(array_filter($this->buttons, fn ($b) => trim($b['label'] ?? '') !== '')),
            'priority' => $this->editing['priority'] ?? 'normal',
            'ttl' => (int) ($this->editing['ttl'] ?? 86400),
            'variables' => $this->editing['variables'] ?? [],
            'is_active' => $this->editing['is_active'] ?? true,
        ];

        if ($this->editingId === -1) {
            PushTemplate::create($data);
        } else {
            PushTemplate::findOrFail($this->editingId)->update($data);
        }

        $this->editingId = null;
        session()->flash('message', 'Template saved.');
    }

    public function toggleActive(int $id): void
    {
        $t = PushTemplate::findOrFail($id);
        $t->update(['is_active' => !$t->is_active]);
    }

    public function delete(int $id): void
    {
        PushTemplate::findOrFail($id)->delete();
        session()->flash('message', 'Template deleted.');
    }

    public function render()
    {
        $templates = PushTemplate::latest()->paginate(10);
        return view('livewire.admin.push-template-manager', [
            'templates' => $templates,
            'priorities' => self::PRIORITIES,
        ]);
    }
}
