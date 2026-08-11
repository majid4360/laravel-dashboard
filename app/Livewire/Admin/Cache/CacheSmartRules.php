<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheSmartRule;
use Livewire\Component;

class CacheSmartRules extends Component
{
    use CacheActions;

    public ?int $editingId = null;
    public string $editEvent = '';
    public array $editTypes = [];
    public bool $editEnabled = true;

    public function create(): void
    {
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $id): void
    {
        $rule = CacheSmartRule::findOrFail($id);
        $this->editingId = $rule->id;
        $this->editEvent = $rule->event;
        $this->editTypes = (array) $rule->cache_types;
        $this->editEnabled = (bool) $rule->is_enabled;
    }

    public function save(): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        $this->validate(['editEvent' => 'required|string|max:100']);

        CacheSmartRule::updateOrCreate(
            ['id' => $this->editingId ?: null],
            [
                'event' => $this->editEvent,
                'cache_types' => array_values(array_unique(array_filter($this->editTypes))),
                'is_enabled' => $this->editEnabled,
            ]
        );

        $this->resetForm();
        $this->toast('Smart rule saved.');
    }

    public function toggle(int $id): void
    {
        $rule = CacheSmartRule::findOrFail($id);
        $rule->update(['is_enabled' => !$rule->is_enabled]);
    }

    public function delete(int $id): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        CacheSmartRule::findOrFail($id)->delete();
        $this->toast('Smart rule deleted.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->editEvent = '';
        $this->editTypes = [];
        $this->editEnabled = true;
    }

    public function render()
    {
        $rules = CacheSmartRule::orderBy('event')->get();
        $cacheTypes = collect($this->cache()->categories())
            ->mapWithKeys(fn ($c) => [$c['id'] => $c['label']]);

        $events = [
            'product.created' => 'Product Created',
            'product.updated' => 'Product Updated',
            'product.deleted' => 'Product Deleted',
            'category.updated' => 'Category Updated',
            'menu.saved' => 'Menu Saved',
            'brand.updated' => 'Brand Updated',
            'seo.updated' => 'SEO Updated',
        ];

        return view('livewire.admin.cache.cache-smart-rules', compact('rules', 'cacheTypes', 'events'));
    }
}
