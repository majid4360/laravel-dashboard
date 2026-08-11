<?php

namespace App\Livewire\Admin;

use App\Models\PushSetting;
use App\Services\Push\EcKeyGenerator;
use Livewire\Component;

class PushSettingsManager extends Component
{
    public array $settings = [];
    public string $provider = 'webpush';
    public string $vapidPublic = '';
    public string $vapidPrivate = '';
    public string $vapidSubject = '';
    public string $fcmServerKey = '';
    public string $onesignalAppId = '';
    public string $onesignalRestKey = '';
    public bool $showVapidPrivate = false;
    public string $generatedPublic = '';
    public string $generatedPrivate = '';

    public function mount(): void
    {
        $this->settings = PushSetting::allSettings();
        $this->provider = $this->settings['provider'] ?? 'webpush';
        $this->vapidPublic = $this->settings['vapid_public_key'] ?? '';
        $this->vapidPrivate = $this->settings['vapid_private_key'] ?? '';
        $this->vapidSubject = $this->settings['vapid_subject'] ?? url('/');
        $this->fcmServerKey = $this->settings['fcm_server_key'] ?? '';
        $this->onesignalAppId = $this->settings['onesignal_app_id'] ?? '';
        $this->onesignalRestKey = $this->settings['onesignal_rest_key'] ?? '';
    }

    public function generateVapid(): void
    {
        try {
            $pem = EcKeyGenerator::generatePem();
        } catch (\RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $key = openssl_pkey_get_private($pem);
        if (!$key) {
            session()->flash('error', 'Failed to read generated VAPID key.');
            return;
        }
        $details = openssl_pkey_get_details($key);
        if (!$details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
            session()->flash('error', 'Failed to read generated VAPID keys.');
            return;
        }

        // Raw uncompressed P-256 point (0x04 || X || Y) is what the browser
        // pushManager.subscribe() and the VAPID JWT "k" parameter expect.
        $publicRaw = EcKeyGenerator::publicPoint($details);

        $this->generatedPrivate = trim($pem);
        $this->generatedPublic = $this->base64UrlEncode($publicRaw);
    }

    public function useGeneratedVapid(): void
    {
        if ($this->generatedPrivate && $this->generatedPublic) {
            $this->vapidPrivate = $this->generatedPrivate;
            $this->vapidPublic = $this->generatedPublic;
        }
    }

    public function save(): void
    {
        $values = [
            'provider' => $this->provider,
            'vapid_public_key' => $this->vapidPublic,
            'vapid_private_key' => $this->vapidPrivate,
            'vapid_subject' => $this->vapidSubject,
            'fcm_server_key' => $this->fcmServerKey,
            'onesignal_app_id' => $this->onesignalAppId,
            'onesignal_rest_key' => $this->onesignalRestKey,
        ];

        foreach ($values as $key => $value) {
            PushSetting::set($key, $value);
        }

        session()->flash('message', 'Push settings saved.');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function render()
    {
        return view('livewire.admin.push-settings-manager');
    }
}
