<?php

namespace App\Livewire\Admin;

use App\Models\SeoSetting;
use Livewire\Component;

class SeoSettings extends Component
{
    public array $settings = [];
    public string $activeTab = 'general';
    public string $message = '';

    public function mount(): void
    {
        $this->settings = SeoSetting::allSettings();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function save(): void
    {
        SeoSetting::setMany($this->settings);
        $this->message = 'SEO settings saved.';
    }

    public function render()
    {
        return view('livewire.admin.seo-settings');
    }
}
