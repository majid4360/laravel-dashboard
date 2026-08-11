<?php

namespace App\Livewire\Admin;

use App\Models\PushAutomation;
use Livewire\Component;
use Livewire\WithPagination;

class PushAutomationManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public array $editing = [];
    public string $filterCategory = '';

    public const PRIORITIES = ['very-low' => 'Very Low', 'low' => 'Low', 'normal' => 'Normal', 'high' => 'High'];

    public function edit(int $id): void
    {
        $automation = PushAutomation::findOrFail($id);
        $this->editingId = $id;
        $this->editing = $automation->toArray();
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function toggleEnabled(int $id): void
    {
        $automation = PushAutomation::findOrFail($id);
        $automation->update(['is_enabled' => !$automation->is_enabled]);
    }

    public function save(): void
    {
        $this->validate([
            'editing.title' => 'required|string|max:255',
            'editing.message' => 'required|string',
        ]);

        PushAutomation::findOrFail($this->editingId)->update([
            'title' => $this->editing['title'],
            'message' => $this->editing['message'],
            'image' => $this->editing['image'] ?? null,
            'icon' => $this->editing['icon'] ?? null,
            'badge' => $this->editing['badge'] ?? null,
            'url' => $this->editing['url'] ?? '/',
            'action_buttons' => $this->editing['action_buttons'] ?? [],
            'priority' => $this->editing['priority'] ?? 'normal',
            'ttl' => (int) ($this->editing['ttl'] ?? 86400),
            'conditions' => $this->editing['conditions'] ?? [],
            'delay_minutes' => $this->editing['delay_minutes'] ?? null,
        ]);

        $this->editingId = null;
        session()->flash('message', 'Automation updated.');
    }

    public function render()
    {
        $events = PushAutomation::allEvents();

        // ensure all events exist in DB
        foreach ($events as $event => $meta) {
            PushAutomation::firstOrCreate(
                ['event' => $event],
                [
                    'name' => $meta['name'],
                    'category' => $meta['category'],
                    'is_enabled' => false,
                    'title' => $meta['name'],
                    'message' => 'Hey {customer_name}! Stay updated with our latest news.',
                    'url' => '/',
                    'priority' => 'normal',
                    'ttl' => 86400,
                    'conditions' => [],
                ]
            );
        }

        $query = PushAutomation::query();
        if ($this->filterCategory) {
            $query->where('category', $this->filterCategory);
        }

        $automations = $query->orderBy('category')->orderBy('name')->paginate(20);

        $categories = collect($events)->pluck('category')->unique()->values();

        return view('livewire.admin.push-automation-manager', [
            'automations' => $automations,
            'categories' => $categories,
            'events' => $events,
            'priorities' => self::PRIORITIES,
        ]);
    }
}
