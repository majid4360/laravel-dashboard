<?php

namespace App\Livewire;

use App\Models\PushPreference;
use App\Models\PushSetting;
use App\Models\PushSubscriber;
use Livewire\Component;

class PushSubscribe extends Component
{
    public bool $showPreferences = false;
    public array $prefs = [];
    public ?string $token = null;
    public ?string $status = null;

    public function mount(): void
    {
        $this->prefs = collect(PushPreference::KEYS)->keys()->mapWithKeys(fn ($key) => [$key => true])->all();
        $this->token = session()->get('push_token');
    }

    public function togglePrefs(): void
    {
        $this->showPreferences = !$this->showPreferences;
    }

    public function savePreferences(string $token): void
    {
        $this->validate([
            'prefs.*' => 'boolean',
        ]);

        try {
            $subscriber = PushSubscriber::where('token', $token)->first();
            if (!$subscriber) {
                $this->status = 'Your subscription is no longer active. Please resubscribe.';
                return;
            }
            $subscriber->preferences()->updateOrCreate(
                ['subscriber_id' => $subscriber->id],
                $this->prefs
            );
            $this->status = 'Preferences saved.';
            $this->showPreferences = false;
        } catch (\Throwable $e) {
            $this->status = 'Failed to save preferences.';
        }
    }

    public function render()
    {
        $enabled = PushSetting::get('vapid_public_key') || PushSetting::get('provider', 'webpush') !== 'webpush';
        $vapidPublic = PushSetting::get('vapid_public_key');

        return view('livewire.push-subscribe', [
            'enabled' => (bool) $enabled,
            'vapidPublic' => $vapidPublic,
            'preferenceLabels' => PushPreference::KEYS,
        ]);
    }
}
