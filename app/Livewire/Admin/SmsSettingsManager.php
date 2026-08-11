<?php

namespace App\Livewire\Admin;

use App\Models\SmsProvider;
use App\Models\SmsSetting;
use Livewire\Component;

class SmsSettingsManager extends Component
{
    public ?int $defaultProviderId = null;
    public string $appName = '';
    public string $status = 'active';
    public bool $logEnabled = true;
    public string $logLevel = 'info';

    public function mount(): void
    {
        $setting = SmsSetting::first();
        $this->defaultProviderId = $setting?->default_provider_id;
        $this->appName = $setting?->app_name ?? config('app.name', '');
        $this->status = $setting?->status ?? 'active';
        $this->logEnabled = $setting?->log_enabled ?? true;
        $this->logLevel = $setting?->log_level ?? 'info';
    }

    public function save(): void
    {
        SmsSetting::updateOrCreate(['id' => 1], [
            'default_provider_id' => $this->defaultProviderId,
            'app_name' => $this->appName,
            'status' => $this->status,
            'log_enabled' => $this->logEnabled,
            'log_level' => $this->logLevel,
        ]);

        session()->flash('message', 'SMS settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.sms-settings-manager', [
            'providers' => SmsProvider::orderBy('is_default', 'desc')->orderBy('priority')->get(),
            'statuses' => ['active' => 'Active', 'maintenance' => 'Maintenance', 'disabled' => 'Disabled'],
            'logLevels' => ['debug' => 'Debug', 'info' => 'Info', 'warning' => 'Warning', 'error' => 'Error'],
        ]);
    }
}