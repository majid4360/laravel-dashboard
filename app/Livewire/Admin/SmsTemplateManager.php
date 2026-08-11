<?php

namespace App\Livewire\Admin;

use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use Livewire\Component;
use Livewire\WithPagination;

class SmsTemplateManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public array $editing = [];

    public function create(): void
    {
        $this->editingId = -1;
        $this->resetEditing();
    }

    public function edit(int $id): void
    {
        $template = SmsTemplate::findOrFail($id);
        $this->editingId = $id;
        $this->editing = $template->toArray();
    }

    public function resetEditing(): void
    {
        $this->editing = [
            'name' => '',
            'type' => 'text',
            'pattern_id' => '',
            'template' => '',
            'variables' => [],
            'description' => '',
            'provider_id' => SmsProvider::where('is_active', true)->value('id'),
            'is_active' => true,
        ];
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function save(): void
    {
        $this->validate([
            'editing.name' => 'required|string|max:255',
            'editing.type' => 'required|string',
            'editing.template' => 'required|string',
        ]);

        $data = [
            'name' => $this->editing['name'],
            'type' => $this->editing['type'],
            'pattern_id' => $this->editing['pattern_id'] ?? null,
            'template' => $this->editing['template'],
            'variables' => $this->editing['variables'] ?? [],
            'description' => $this->editing['description'] ?? null,
            'provider_id' => $this->editing['provider_id'] ?? null,
            'is_active' => $this->editing['is_active'] ?? true,
        ];

        if ($this->editingId === -1) {
            SmsTemplate::create($data);
        } else {
            SmsTemplate::findOrFail($this->editingId)->update($data);
        }

        $this->editingId = null;
        session()->flash('message', 'Template saved.');
    }

    public function toggleActive(int $id): void
    {
        $t = SmsTemplate::findOrFail($id);
        $t->update(['is_active' => !$t->is_active]);
    }

    public function delete(int $id): void
    {
        SmsTemplate::findOrFail($id)->delete();
        session()->flash('message', 'Template deleted.');
    }

    public function render()
    {
        return view('livewire.admin.sms-template-manager', [
            'templates' => SmsTemplate::with('provider')->latest()->paginate(10),
            'providers' => SmsProvider::where('is_active', true)->get(),
            'types' => ['text' => 'Text', 'otp' => 'OTP / Pattern', 'bulk' => 'Bulk'],
        ]);
    }
}