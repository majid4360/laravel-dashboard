<?php

namespace App\Livewire\Admin;

use App\Models\AppearanceSetting;
use App\Models\Image;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;

class AppearanceSettings extends Component
{
    use WithFileUploads;

    public array $settings = [];

    // uploads
    public $faviconUpload = null;
    public $faviconRetinaUpload = null;
    public $logoUpload = null;
    public $notifImageUpload = null;
    public $bgImageUpload = null;
    public $defaultImageUpload = null;
    public $mobileLogoUpload = null;
    public $mobileBgImageUpload = null;
    public $mobileNotifImageUpload = null;

    // image picker targets
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;

    public function mount(): void
    {
        foreach (AppearanceSetting::allSettings() as $key => $value) {
            $this->settings[$key] = $value;
        }
    }

    public function save()
    {
        $uploadMap = [
            'favicon' => 'faviconUpload',
            'favicon_retina' => 'faviconRetinaUpload',
            'logo' => 'logoUpload',
            'notif_bar_image' => 'notifImageUpload',
            'background_image' => 'bgImageUpload',
            'default_image' => 'defaultImageUpload',
            'mobile_menu_logo' => 'mobileLogoUpload',
            'mobile_background_image' => 'mobileBgImageUpload',
            'mobile_notif_bar_image' => 'mobileNotifImageUpload',
        ];

        $manager = new ImageManager(new Driver());

        foreach ($uploadMap as $settingKey => $uploadProp) {
            if ($this->$uploadProp) {
                $this->validateOnly($uploadProp, [$uploadProp => 'image|max:5120']);
                $hash = md5(uniqid());
                $ext = $settingKey === 'favicon' || $settingKey === 'favicon_retina' ? 'png' : 'webp';
                $img = $manager->decodePath($this->$uploadProp->getRealPath());
                if ($settingKey === 'favicon') {
                    $img->resize(32, 32);
                } elseif ($settingKey === 'favicon_retina') {
                    $img->resize(64, 64);
                } else {
                    $img->scaleDown(width: 1200);
                }
                $path = "appearance/{$hash}.{$ext}";
                $img->save(storage_path("app/public/{$path}"));
                $this->settings[$settingKey] = $path;
                $this->$uploadProp = null;
            }
        }

        foreach ($this->settings as $key => $value) {
            AppearanceSetting::setValue($key, $value);
        }

        session()->flash('message', 'Appearance settings saved.');
    }

    public function selectImage(string $path): void
    {
        $map = [
            'favicon' => 'favicon',
            'favicon_retina' => 'favicon_retina',
            'logo' => 'logo',
            'notif_bar_image' => 'notif_bar_image',
            'bg_image' => 'background_image',
            'default_image' => 'default_image',
            'mobile_menu_logo' => 'mobile_menu_logo',
            'mobile_bg_image' => 'mobile_background_image',
            'mobile_notif_image' => 'mobile_notif_bar_image',
        ];
        if (isset($map[$this->pickerTarget])) {
            $this->settings[$map[$this->pickerTarget]] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:10240']);
        $manager = new ImageManager(new Driver());
        foreach ($this->pickerNewUploads as $upload) {
            $hash = md5(uniqid() . $upload->getClientOriginalName());
            $img = $manager->decodePath($upload->getRealPath());
            $img->save(storage_path("app/public/images/{$hash}.webp"));
            foreach (['small' => 150, 'medium' => 400, 'large' => 800] as $label => $maxDim) {
                $r = $manager->decodePath($upload->getRealPath());
                $r->scaleDown(width: $maxDim, height: $maxDim);
                $r->save(storage_path("app/public/images/{$hash}_{$label}.webp"));
            }
            Image::create([
                'original_name' => $upload->getClientOriginalName(),
                'filename' => "{$hash}.webp",
                'path' => "images/{$hash}.webp",
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => auth()->id(),
            ]);
            $this->selectImage("images/{$hash}.webp");
        }
        $this->pickerNewUploads = [];
    }

    public function render()
    {
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.appearance-settings', compact('pickerImages'));
    }
}
