<?php

namespace App\Livewire\Admin;

use App\Models\BankAccount;
use App\Models\Image;
use App\Models\Setting;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;

class SettingsManager extends Component
{
    use WithFileUploads;

    public string $activeTab = 'general';
    public array $settings = [];
    public $aboutImageUpload = null;
    public $footerLogoUpload = null;

    // bank accounts
    public array $bankAccounts = [];
    public ?int $editingBankId = null;

    // footer services (dynamic)
    public array $footerServices = [];

    // shop hours (7 days)
    public array $shopHours = [];

    // image picker
    public ?string $pickerTarget = null;
    public ?int $pickerServiceIndex = null;
    public $pickerNewUploads = [];

    public function mount(): void
    {
        foreach (Setting::allSettings() as $key => $value) {
            $this->settings[$key] = $value;
        }

        $services = json_decode($this->settings['footer_services'] ?? '[]', true) ?: [];
        $this->footerServices = array_values($services);

        $hours = json_decode($this->settings['shop_hours'] ?? '[]', true) ?: [];
        if (!$hours) {
            foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day) {
                $hours[] = ['day' => $day, 'open' => '09:00', 'close' => '18:00', 'closed' => false];
            }
        }
        $this->shopHours = $hours;

        $this->loadBankAccounts();
    }

    private function loadBankAccounts(): void
    {
        $this->bankAccounts = BankAccount::orderBy('id')->get()->map(fn ($b) => [
            'id' => $b->id,
            'bank_name' => $b->bank_name,
            'cart_number' => $b->cart_number ?? '',
            'terminal_id' => $b->terminal_id ?? '',
            'gate_number' => $b->gate_number ?? '',
            'user_name' => $b->user_name ?? '',
            'password' => $b->password ?? '',
            'compute_to_irr' => (bool) $b->compute_to_irr,
            'direct_redirect' => (bool) $b->direct_redirect,
            'is_active' => (bool) $b->is_active,
        ])->toArray();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function saveSettings()
    {
        $uploadMap = ['about_image' => 'aboutImageUpload', 'footer_logo' => 'footerLogoUpload'];
        $manager = new ImageManager(new Driver());

        foreach ($uploadMap as $settingKey => $uploadProp) {
            if ($this->$uploadProp) {
                $this->validateOnly($uploadProp, [$uploadProp => 'image|max:10240']);
                $hash = md5(uniqid());
                $img = $manager->decodePath($this->$uploadProp->getRealPath());
                $img->scaleDown(width: 1200);
                $path = "settings/{$hash}.webp";
                $img->save(storage_path("app/public/{$path}"));
                $this->settings[$settingKey] = $path;
                $this->$uploadProp = null;
            }
        }

        $this->settings['footer_services'] = json_encode($this->footerServices);
        $this->settings['shop_hours'] = json_encode($this->shopHours);

        foreach ($this->settings as $key => $value) {
            Setting::setValue($key, $value);
        }

        session()->flash('message', 'Settings saved successfully.');
    }

    // --- Footer Services ---
    public function addFooterService(): void
    {
        $this->footerServices[] = ['title' => '', 'description' => '', 'image' => null];
    }

    public function removeFooterService(int $index): void
    {
        unset($this->footerServices[$index]);
        $this->footerServices = array_values($this->footerServices);
    }

    public function openServiceImagePicker(int $index): void
    {
        $this->pickerTarget = 'footer_service';
        $this->pickerServiceIndex = $index;
        $this->pickerNewUploads = [];
    }

    // --- Bank Accounts ---
    public function addBankAccount(): void
    {
        $this->bankAccounts[] = [
            'id' => null,
            'bank_name' => '',
            'cart_number' => '',
            'terminal_id' => '',
            'gate_number' => '',
            'user_name' => '',
            'password' => '',
            'compute_to_irr' => true,
            'direct_redirect' => false,
            'is_active' => true,
        ];
    }

    public function removeBankAccount(int $index): void
    {
        $acct = $this->bankAccounts[$index] ?? null;
        if ($acct && !empty($acct['id'])) {
            BankAccount::find($acct['id'])?->delete();
        }
        unset($this->bankAccounts[$index]);
        $this->bankAccounts = array_values($this->bankAccounts);
    }

    public function saveBankAccounts(): void
    {
        foreach ($this->bankAccounts as $acct) {
            $data = [
                'bank_name' => $acct['bank_name'],
                'cart_number' => $acct['cart_number'] ?: null,
                'terminal_id' => $acct['terminal_id'] ?: null,
                'gate_number' => $acct['gate_number'] ?: null,
                'user_name' => $acct['user_name'] ?: null,
                'password' => $acct['password'] ?: null,
                'compute_to_irr' => $acct['compute_to_irr'] ?? false,
                'direct_redirect' => $acct['direct_redirect'] ?? false,
                'is_active' => $acct['is_active'] ?? false,
            ];
            if (!empty($acct['id'])) {
                BankAccount::find($acct['id'])?->update($data);
            } else {
                BankAccount::create($data);
            }
        }
        $this->loadBankAccounts();
        session()->flash('message', 'Bank accounts saved.');
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'about_image') {
            $this->settings['about_image'] = $path;
        } elseif ($this->pickerTarget === 'footer_logo') {
            $this->settings['footer_logo'] = $path;
        } elseif ($this->pickerTarget === 'footer_service' && $this->pickerServiceIndex !== null) {
            $this->footerServices[$this->pickerServiceIndex]['image'] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerServiceIndex = null;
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
        return view('livewire.admin.settings-manager', compact('pickerImages'));
    }
}
