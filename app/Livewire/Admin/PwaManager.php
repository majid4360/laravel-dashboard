<?php

namespace App\Livewire\Admin;

use App\Models\PwaSetting;
use App\Services\Pwa\PwaService;
use Livewire\Component;
use Livewire\WithFileUploads;

class PwaManager extends Component
{
    use WithFileUploads;

    public string $activeTab = 'general';
    public array $settings = [];
    public array $shortcuts = [];
    public array $categories = [];
    public array $offlinePages = [];
    public array $offlineAssets = [];
    public array $syncActions = [];
    public $iconUpload = null;
    public string $message = '';

    public const DISPLAY_MODES = ['standalone' => 'Standalone', 'fullscreen' => 'Fullscreen', 'minimal-ui' => 'Minimal UI', 'browser' => 'Browser'];
    public const ORIENTATIONS = ['any' => 'Any', 'portrait' => 'Portrait', 'landscape' => 'Landscape'];
    public const CACHE_STRATEGIES = ['cache_first' => 'Cache First', 'network_first' => 'Network First', 'stale_while_revalidate' => 'Stale While Revalidate', 'network_only' => 'Network Only'];
    public const UPDATE_STRATEGIES = ['automatic' => 'Automatic Update', 'manual' => 'Manual Update', 'force' => 'Force Update'];
    public const ICON_SIZES = [72, 96, 128, 144, 152, 192, 384, 512];

    public const OFFLINE_OPTIONS = [
        'homepage' => 'Homepage',
        'product' => 'Product Pages',
        'categories' => 'Categories',
        'blog' => 'Blog',
        'account' => 'Account',
        'cart' => 'Shopping Cart',
        'static' => 'Static Pages',
    ];

    public const SYNC_OPTIONS = [
        'cart' => 'Shopping cart updates',
        'wishlist' => 'Wishlist changes',
        'review' => 'Review submissions',
        'contact' => 'Contact forms',
        'appointment' => 'Appointment requests',
    ];

    public function mount(): void
    {
        $this->settings = PwaSetting::allSettings();
        $this->shortcuts = json_decode($this->settings['shortcuts'] ?? '[]', true) ?: [];
        $this->categories = json_decode($this->settings['categories'] ?? '["shopping"]', true) ?: ['shopping'];
        $this->offlinePages = json_decode($this->settings['offline_pages'] ?? '["/", "/shop", "/blog"]', true) ?: [];
        $this->offlineAssets = json_decode($this->settings['offline_assets'] ?? '[]', true) ?: [];
        $this->syncActions = json_decode($this->settings['sync_actions'] ?? '["cart","wishlist","review"]', true) ?: [];
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function addShortcut(): void
    {
        $this->shortcuts[] = ['name' => '', 'short_name' => '', 'description' => '', 'url' => '/'];
    }

    public function removeShortcut(int $index): void
    {
        unset($this->shortcuts[$index]);
        $this->shortcuts = array_values($this->shortcuts);
    }

    public function addCategory(): void
    {
        $this->categories[] = '';
    }

    public function removeCategory(int $index): void
    {
        unset($this->categories[$index]);
        $this->categories = array_values($this->categories);
    }

    public function addOfflineAsset(): void
    {
        $this->offlineAssets[] = '';
    }

    public function removeOfflineAsset(int $index): void
    {
        unset($this->offlineAssets[$index]);
        $this->offlineAssets = array_values($this->offlineAssets);
    }

    public function generateIcons(): void
    {
        $this->validate(['iconUpload' => 'required|image|max:5120']);
        $hash = md5(uniqid());
        $path = $this->iconUpload->storeAs('pwa', "source-{$hash}.png", 'public');

        try {
            $generated = app(PwaService::class)->generateIconsFromSource($path);
            foreach ($generated as $key => $filename) {
                $this->settings[$key] = '/' . $filename;
            }
            PwaSetting::setMany($generated);
            $this->message = 'Icons generated successfully from the source image.';
        } catch (\Throwable $e) {
            $this->message = 'Icon generation failed: ' . $e->getMessage();
        }
        $this->iconUpload = null;
    }

    public function clearCache(): void
    {
        $this->message = 'Service worker will clear the cache on its next activation. A new version has been tagged.';
        PwaSetting::set('app_version', (string) ((float) ($this->settings['app_version'] ?? '1.0.0') + 0.1));
        $this->settings['app_version'] = (string) ((float) ($this->settings['app_version'] ?? '1.0.0'));
    }

    public function save(): void
    {
        $this->settings['shortcuts'] = json_encode(array_values(array_filter($this->shortcuts, fn ($s) => !empty($s['name']))));
        $this->settings['categories'] = json_encode(array_values(array_filter($this->categories, fn ($c) => trim($c) !== '')));
        $this->settings['offline_pages'] = json_encode(array_values($this->offlinePages));
        $this->settings['offline_assets'] = json_encode(array_values(array_filter($this->offlineAssets, fn ($a) => trim($a) !== '')));
        $this->settings['sync_actions'] = json_encode(array_values($this->syncActions));

        PwaSetting::setMany($this->settings);
        $this->message = 'PWA settings saved.';
    }

    public function render()
    {
        return view('livewire.admin.pwa-manager', [
            'displayModes' => self::DISPLAY_MODES,
            'orientations' => self::ORIENTATIONS,
            'cacheStrategies' => self::CACHE_STRATEGIES,
            'updateStrategies' => self::UPDATE_STRATEGIES,
            'iconSizes' => self::ICON_SIZES,
            'offlineOptions' => self::OFFLINE_OPTIONS,
            'syncOptions' => self::SYNC_OPTIONS,
            'service' => app(PwaService::class),
        ]);
    }
}
