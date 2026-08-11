<?php

namespace App\Livewire\Admin;

use App\Models\StoreSetting;
use Livewire\Component;

class StoreSettingsManager extends Component
{
    use \Livewire\WithFileUploads;

    public array $settings = [];
    public $logoUpload = null;
    public string $activeTab = 'general';

    public function mount(): void
    {
        foreach (StoreSetting::allSettings() as $key => $value) {
            $this->settings[$key] = $value;
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function save(): void
    {
        if ($this->logoUpload) {
            $this->validate(['logoUpload' => 'image|max:5120']);
            $img = (new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver()))
                ->decodePath($this->logoUpload->getRealPath());
            $hash = md5(uniqid());
            $img->scaleDown(width: 600);
            $path = "settings/{$hash}.webp";
            $img->save(storage_path("app/public/{$path}"));
            $this->settings['email_logo'] = $path;
            $this->logoUpload = null;
        }

        foreach ($this->settings as $key => $value) {
            StoreSetting::setValue($key, $value);
        }
        session()->flash('message', 'Settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.store-settings-manager');
    }
}
