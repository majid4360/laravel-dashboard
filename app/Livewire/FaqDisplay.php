<?php

namespace App\Livewire;

use App\Models\FaqGroup;
use App\Models\FaqSetting;
use Livewire\Component;

class FaqDisplay extends Component
{
    public ?string $assignableType = null;
    public ?int $assignableId = null;

    public function render()
    {
        $settings = FaqSetting::allSettings();

        $query = FaqGroup::with('activeItems')->where('status', 'active')->orderBy('sort_order');

        if ($this->assignableType && $this->assignableId) {
            $modelClass = match ($this->assignableType) {
                'product' => \App\Models\Product::class,
                'category' => \App\Models\Category::class,
                'brand' => \App\Models\Brand::class,
                'service' => \App\Models\AppointmentService::class,
                default => null,
            };
            if ($modelClass) {
                $query->whereHasMorph('products', $modelClass, fn ($q) => $q->whereKey($this->assignableId));
            }
        }

        $groups = $query->get();
        $faqs = collect();
        foreach ($groups as $group) {
            foreach ($group->activeItems as $item) {
                $faqs->push(['q' => $item->question, 'a' => $item->answer ?? '']);
            }
        }

        return view('livewire.faq-display', compact('settings', 'groups', 'faqs'));
    }
}
