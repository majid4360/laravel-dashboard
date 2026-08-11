<?php

namespace App\Livewire;

use App\Models\PwaSetting;
use Livewire\Component;

class PwaInstallPrompt extends Component
{
    public function render()
    {
        $s = PwaSetting::allSettings();
        $enabled = ($s['install_prompt_enabled'] ?? '1') === '1';

        return view('livewire.pwa-install-prompt', [
            'enabled' => $enabled,
            'title' => str_replace('{app_name}', $s['app_name'] ?? config('app.name'), $s['install_prompt_title'] ?? 'Install {app_name}'),
            'message' => $s['install_prompt_message'] ?? 'Get instant access with one tap.',
            'buttonText' => $s['install_button_text'] ?? 'Install App',
            'reminderInterval' => (int) ($s['install_reminder_interval'] ?? 3),
            'afterVisits' => (int) ($s['install_after_visits'] ?? 2),
            'afterSeconds' => (int) ($s['install_after_seconds'] ?? 15),
            'themeColor' => $s['theme_color'] ?? '#4f46e5',
        ]);
    }
}
