<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\ReviewCriterion;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewCriteriaManager extends Component
{
    use WithPagination;

    public ?int $categoryId = null;
    public ?int $productId = null;
    public array $criteria = [];

    public const SCALES = ['5' => '5 Star', '10' => '10 Point', 'percent' => 'Percentage'];
    public const TYPES = ['slider' => 'Slider', 'stars' => 'Stars'];

    public function mount(): void
    {
        $this->loadCriteria();
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->loadCriteria();
    }

    public function loadCriteria(): void
    {
        $query = ReviewCriterion::query();

        if ($this->categoryId) {
            $query->where('category_id', $this->categoryId);
        } else {
            $query->whereNull('category_id');
        }

        $this->criteria = $query->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'scale' => $c->scale,
                'type' => $c->type,
                'is_required' => (bool) $c->is_required,
                'status' => $c->status,
            ])
            ->toArray();
    }

    public function addCriterion(): void
    {
        $this->criteria[] = [
            'id' => null,
            'name' => '',
            'scale' => '5',
            'type' => 'slider',
            'is_required' => true,
            'status' => 'active',
        ];
    }

    public function removeCriterion(int $index): void
    {
        if (isset($this->criteria[$index]['id'])) {
            ReviewCriterion::find($this->criteria[$index]['id'])?->delete();
        }
        unset($this->criteria[$index]);
        $this->criteria = array_values($this->criteria);
    }

    public function moveCriterionUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->criteria[$index];
            $this->criteria[$index] = $this->criteria[$index - 1];
            $this->criteria[$index - 1] = $tmp;
        }
    }

    public function moveCriterionDown(int $index): void
    {
        if ($index < count($this->criteria) - 1) {
            $tmp = $this->criteria[$index];
            $this->criteria[$index] = $this->criteria[$index + 1];
            $this->criteria[$index + 1] = $tmp;
        }
    }

    public function save(): void
    {
        $this->validate([
            'criteria.*.name' => 'required|string|max:255',
        ]);

        $keptIds = [];
        foreach ($this->criteria as $i => $c) {
            $data = [
                'name' => $c['name'],
                'scale' => $c['scale'],
                'type' => $c['type'],
                'sort_order' => $i,
                'is_required' => $c['is_required'] ?? false,
                'status' => $c['status'] ?? 'active',
            ];

            if ($c['id']) {
                $criterion = ReviewCriterion::find($c['id']);
                $criterion?->update($data);
                $keptIds[] = $c['id'];
            } else {
                $created = ReviewCriterion::create(array_merge($data, [
                    'category_id' => $this->categoryId,
                ]));
                $keptIds[] = $created->id;
            }
        }

        // Remove deleted
        ReviewCriterion::where('category_id', $this->categoryId)
            ->whereNotIn('id', $keptIds)
            ->delete();

        $this->loadCriteria();
        session()->flash('message', 'Review criteria saved.');
    }

    public function render()
    {
        $categories = Category::orderBy('name')->get();
        return view('livewire.admin.review-criteria-manager', [
            'categories' => $categories,
            'scales' => self::SCALES,
            'types' => self::TYPES,
        ]);
    }
}
