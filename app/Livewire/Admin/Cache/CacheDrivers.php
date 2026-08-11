<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Services\Cache\CacheDriverManager;
use Livewire\Component;

class CacheDrivers extends Component
{
    use CacheActions;

    public string $switchTo = '';

    public function switchDriver(): void
    {
        if ($this->failIfNotAllowed('drivers')) {
            return;
        }
        if ($this->switchTo === '') {
            return;
        }
        try {
            $result = app(CacheDriverManager::class)->switch($this->switchTo);
            $this->toast('Switched cache driver to ' . $result['driver'] . '.');
        } catch (\RuntimeException $e) {
            $this->toast($e->getMessage(), 'error');
        }
        $this->switchTo = '';
    }

    public function render()
    {
        $manager = app(CacheDriverManager::class);
        $active = $manager->active();
        $available = $manager->available();
        $drivers = collect($manager->configured())
            ->map(fn ($store) => $manager->inspect($store))
            ->values();

        return view('livewire.admin.cache.cache-drivers', compact('active', 'available', 'drivers'));
    }
}
