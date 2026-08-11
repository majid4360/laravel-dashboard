<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentService;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Models\FaqSetting;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class FaqManager extends Component
{
    use WithPagination;

    // list
    public string $search = '';
    public string $filterStatus = '';
    public ?int $previewId = null;

    // form
    public ?int $editingId = null;
    public string $title = '';
    public string $description = '';
    public string $status = 'draft';
    public int $sort_order = 0;
    public string $adminNotes = '';

    // assignments
    public array $selectedProducts = [];
    public array $selectedCategories = [];
    public array $selectedBrands = [];
    public array $selectedServices = [];

    // questions
    public array $items = [];

    // display settings
    public array $displaySettings = [];

    protected $rules = [
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'status' => 'required|in:active,draft',
    ];

    public function mount(): void
    {
        foreach (FaqSetting::allSettings() as $key => $value) {
            $this->displaySettings[$key] = $value;
        }
    }

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1;
        $this->items = [
            ['key' => 'q1', 'question' => 'What material is this product made from?', 'answer' => '', 'icon' => '❓', 'is_open_default' => true, 'status' => 'active'],
            ['key' => 'q2', 'question' => 'How long does shipping take?', 'answer' => '', 'icon' => '🚚', 'is_open_default' => false, 'status' => 'active'],
        ];
    }

    public function edit(int $id): void
    {
        $group = FaqGroup::with('items', 'products', 'categories', 'brands', 'services')->findOrFail($id);
        $this->editingId = $id;
        $this->title = $group->title;
        $this->description = $group->description ?? '';
        $this->status = $group->status;
        $this->sort_order = $group->sort_order;
        $this->adminNotes = $group->admin_notes ?? '';
        $this->selectedProducts = $group->products->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->selectedCategories = $group->categories->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->selectedBrands = $group->brands->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->selectedServices = $group->services->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->items = $group->items->map(fn ($it, $i) => [
            'key' => 'q' . $it->id,
            'question' => $it->question,
            'answer' => $it->answer ?? '',
            'icon' => $it->icon,
            'is_open_default' => (bool) $it->is_open_default,
            'status' => $it->status,
        ])->toArray();
    }

    public function resetForm(): void
    {
        $this->title = '';
        $this->description = '';
        $this->status = 'draft';
        $this->sort_order = 0;
        $this->adminNotes = '';
        $this->selectedProducts = [];
        $this->selectedCategories = [];
        $this->selectedBrands = [];
        $this->selectedServices = [];
        $this->items = [];
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->previewId = null;
        $this->resetForm();
    }

    // --- Questions ---
    public function addItem(): void
    {
        $key = 'q' . uniqid();
        $this->items[] = ['key' => $key, 'question' => '', 'answer' => '', 'icon' => '❓', 'is_open_default' => false, 'status' => 'active'];
    }

    public function duplicateItem(int $index): void
    {
        $item = $this->items[$index] ?? null;
        if (!$item) return;
        $this->items[] = [
            'key' => 'q' . uniqid(),
            'question' => $item['question'] . ' (copy)',
            'answer' => $item['answer'],
            'icon' => $item['icon'],
            'is_open_default' => false,
            'status' => $item['status'],
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function moveItemUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->items[$index];
            $this->items[$index] = $this->items[$index - 1];
            $this->items[$index - 1] = $tmp;
        }
    }

    public function moveItemDown(int $index): void
    {
        if ($index < count($this->items) - 1) {
            $tmp = $this->items[$index];
            $this->items[$index] = $this->items[$index + 1];
            $this->items[$index + 1] = $tmp;
        }
    }

    // --- Display settings ---
    public function saveDisplaySettings(): void
    {
        foreach ($this->displaySettings as $key => $value) {
            FaqSetting::setValue($key, $value);
        }
        session()->flash('message', 'Display settings saved.');
    }

    // --- Save group ---
    public function save(): void
    {
        $this->validate();
        if (count($this->items) === 0) {
            $this->addError('items', 'At least one question is required.');
            return;
        }

        $data = [
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'admin_notes' => $this->adminNotes,
        ];

        if ($this->editingId === -1) {
            $group = FaqGroup::create($data);
        } else {
            $group = FaqGroup::findOrFail($this->editingId);
            $group->update($data);
        }

        // assignments
        $group->products()->sync($this->selectedProducts);
        $group->categories()->sync($this->selectedCategories);
        $group->brands()->sync($this->selectedBrands);
        $group->services()->sync($this->selectedServices);

        // items
        $group->items()->delete();
        foreach ($this->items as $i => $item) {
            $group->items()->create([
                'question' => $item['question'],
                'answer' => $item['answer'] ?? '',
                'icon' => $item['icon'] ?? null,
                'is_open_default' => $item['is_open_default'] ?? false,
                'status' => $item['status'] ?? 'active',
                'sort_order' => $i,
            ]);
        }

        auth()->user()?->logActivity('faq_saved', "Saved FAQ group: {$group->title}");
        session()->flash('message', 'FAQ group saved.');
        $this->editingId = $group->id;
    }

    public function duplicate(int $id): void
    {
        $group = FaqGroup::with('items', 'products', 'categories', 'brands', 'services')->findOrFail($id);
        $copy = FaqGroup::create([
            'title' => $group->title . ' (Copy)',
            'description' => $group->description,
            'status' => 'draft',
            'sort_order' => $group->sort_order,
            'admin_notes' => $group->admin_notes,
        ]);
        $copy->products()->sync($group->products->pluck('id'));
        $copy->categories()->sync($group->categories->pluck('id'));
        $copy->brands()->sync($group->brands->pluck('id'));
        $copy->services()->sync($group->services->pluck('id'));
        foreach ($group->items as $i => $item) {
            $copy->items()->create([
                'question' => $item->question,
                'answer' => $item->answer,
                'icon' => $item->icon,
                'is_open_default' => $item->is_open_default,
                'status' => $item->status,
                'sort_order' => $item->sort_order,
            ]);
        }
        session()->flash('message', 'FAQ group duplicated.');
    }

    public function delete(int $id): void
    {
        FaqGroup::findOrFail($id)->delete();
        session()->flash('message', 'FAQ group deleted.');
    }

    public function preview(int $id): void
    {
        $this->previewId = $id;
    }

    public function closePreview(): void
    {
        $this->previewId = null;
    }

    public function render()
    {
        $groups = FaqGroup::withCount('items')
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%' . $this->search . '%'))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()->paginate(10);

        $products = Product::orderBy('name')->take(300)->get();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $services = AppointmentService::orderBy('name')->get();
        $preview = $this->previewId ? FaqGroup::with('items')->find($this->previewId) : null;

        return view('livewire.admin.faq-manager', compact('groups', 'products', 'categories', 'brands', 'services', 'preview'));
    }
}
