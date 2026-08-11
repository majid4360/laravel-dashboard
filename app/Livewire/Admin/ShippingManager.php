<?php

namespace App\Livewire\Admin;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Livewire\Component;

class ShippingManager extends Component
{
    use \Livewire\WithPagination;

    public ?int $editingZoneId = null;
    public string $zoneName = '';
    public array $zoneCountries = [];
    public bool $zoneActive = true;

    public array $methodForms = []; // per-zone dynamic methods

    public function createZone(): void
    {
        $this->editingZoneId = -1;
        $this->zoneName = '';
        $this->zoneCountries = [];
        $this->zoneActive = true;
    }

    public function editZone(int $id): void
    {
        $zone = ShippingZone::with('methods')->findOrFail($id);
        $this->editingZoneId = $id;
        $this->zoneName = $zone->name;
        $this->zoneCountries = $zone->countries ?? [];
        $this->zoneActive = $zone->is_active;
        $this->methodForms = $zone->methods->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'type' => $m->type,
            'cost' => (string) $m->cost,
            'free_threshold' => $m->free_threshold !== null ? (string) $m->free_threshold : '',
            'is_active' => (bool) $m->is_active,
        ])->toArray();
    }

    public function cancelZone(): void
    {
        $this->editingZoneId = null;
        $this->zoneName = '';
        $this->zoneCountries = [];
        $this->methodForms = [];
    }

    public function saveZone(): void
    {
        $this->validate(['zoneName' => 'required|string|max:255']);

        $countries = array_values(array_map(fn ($c) => strtoupper(trim((string) $c)), $this->zoneCountries));

        if ($this->editingZoneId === -1) {
            $zone = ShippingZone::create(['name' => $this->zoneName, 'countries' => $countries, 'is_active' => $this->zoneActive]);
        } else {
            $zone = ShippingZone::findOrFail($this->editingZoneId);
            $zone->update(['name' => $this->zoneName, 'countries' => $countries, 'is_active' => $this->zoneActive]);
        }

        $kept = [];
        foreach ($this->methodForms as $mf) {
            $data = [
                'name' => $mf['name'],
                'type' => $mf['type'],
                'cost' => $mf['cost'] !== '' ? $mf['cost'] : 0,
                'free_threshold' => $mf['free_threshold'] !== '' ? $mf['free_threshold'] : null,
                'is_active' => $mf['is_active'] ?? false,
            ];
            if (!empty($mf['id'])) {
                ShippingMethod::find($mf['id'])?->update($data);
                $kept[] = $mf['id'];
            } else {
                $method = $zone->methods()->create($data);
                $kept[] = $method->id;
            }
        }
        if ($this->editingZoneId !== -1) {
            ShippingMethod::where('shipping_zone_id', $zone->id)->whereNotIn('id', $kept)->delete();
        }

        $this->cancelZone();
        session()->flash('message', 'Shipping zone saved.');
    }

    public function addMethod(): void
    {
        $this->methodForms[] = ['id' => null, 'name' => '', 'type' => 'flat_rate', 'cost' => '0', 'free_threshold' => '', 'is_active' => true];
    }

    public function removeMethod(int $index): void
    {
        $mf = $this->methodForms[$index] ?? null;
        if ($mf && !empty($mf['id'])) {
            ShippingMethod::find($mf['id'])?->delete();
        }
        unset($this->methodForms[$index]);
        $this->methodForms = array_values($this->methodForms);
    }

    public function deleteZone(int $id): void
    {
        ShippingZone::findOrFail($id)->delete();
        session()->flash('message', 'Zone deleted.');
    }

    public function render()
    {
        $zones = ShippingZone::withCount('methods')->orderBy('sort_order')->paginate(10);
        $countries = \App\Support\Countries::all();
        return view('livewire.admin.shipping-manager', compact('zones', 'countries'));
    }
}
