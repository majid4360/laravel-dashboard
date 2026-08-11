<?php

namespace App\Livewire\Admin;

use App\Models\DashboardLayout;
use App\Support\WidgetRegistry;
use Livewire\Component;

class DashboardCustomizer extends Component
{
    public array $widgets = [];
    public bool $open = false;

    public function mount(): void
    {
        $this->open = request()->boolean('customizer');
        $this->loadWidgets();
    }

    public function toggleWidget(string $id): void
    {
        $this->widgets = array_map(function ($w) use ($id) {
            if ($w['id'] === $id) {
                $w['visible'] = !$w['visible'];
            }
            return $w;
        }, $this->widgets);
        $this->save();
    }

    public function moveUp(string $id): void
    {
        $this->move($id, -1);
    }

    public function moveDown(string $id): void
    {
        $this->move($id, 1);
    }

    public function move(string $id, int $dir): void
    {
        $idx = array_search($id, array_column($this->widgets, 'id'));
        if ($idx === false) {
            return;
        }
        $swap = $idx + $dir;
        if ($swap < 0 || $swap >= count($this->widgets)) {
            return;
        }
        $tmp = $this->widgets[$idx];
        $this->widgets[$idx] = $this->widgets[$swap];
        $this->widgets[$swap] = $tmp;
        $this->save();
    }

    public function resetWidgets(): void
    {
        $this->widgets = collect(WidgetRegistry::WIDGETS)
            ->map(fn ($w, $id) => ['id' => $id, 'visible' => true, 'position' => $w['position']])
            ->sortBy('position')->values()->toArray();
        $this->save();
    }

    public function toggleOpen(): void
    {
        $this->open = !$this->open;
    }

    public function save()
    {
        DashboardLayout::updateOrCreate(
            ['user_id' => auth()->id()],
            ['widgets' => $this->widgets]
        );
        return redirect()->route('dashboard', ['customizer' => 1]);
    }

    private function loadWidgets(): void
    {
        $saved = DashboardLayout::where('user_id', auth()->id())->first();
        if ($saved && is_array($saved->widgets)) {
            $this->widgets = $saved->widgets;
            return;
        }
        $this->resetWidgets();
    }

    public function render()
    {
        return view('livewire.admin.dashboard-customizer');
    }
}
