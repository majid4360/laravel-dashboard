<?php

namespace App\Livewire\Admin;

use App\Models\SmsProvider;
use App\Models\SmsSetting;
use App\SMS\CreditManager;
use App\SMS\SmsManager;
use Livewire\Component;
use Livewire\WithPagination;

class SmsProviderManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public array $editing = [];
    public array $config = [];
    public array $creditResults = [];

    public function create(): void
    {
        $this->editingId = -1;
        $this->resetEditing();
    }

    public function edit(int $id): void
    {
        $provider = SmsProvider::findOrFail($id);
        $this->editingId = $id;
        $this->editing = $provider->toArray();
        $this->config = is_array($provider->config) ? $provider->config : [];
    }

    public function selectDriver(): void
    {
        $driver = $this->editing['driver'] ?? 'smsir';
        $driverClass = SmsManager::DRIVERS[$driver] ?? null;
        $fieldDefs = $driverClass ? (new $driverClass())->getConfigFields() : [];
        $this->config = [];
        foreach ($fieldDefs as $field) {
            $this->config[$field['key']] = $field['default'] ?? '';
        }
    }

    public function resetEditing(): void
    {
        $this->editingId = null;
        $this->editing = [
            'name' => '',
            'driver' => 'smsir',
            'sender' => '',
            'is_active' => true,
            'is_default' => false,
            'priority' => 10,
            'timeout' => 30,
            'max_per_minute' => 60,
            'description' => '',
        ];
        $this->config = [];
        $this->selectDriver();
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function save(): void
    {
        $this->validate([
            'editing.name' => 'required|string|max:255',
            'editing.driver' => 'required|string',
        ]);

        $data = [
            'name' => $this->editing['name'],
            'driver' => $this->editing['driver'],
            'sender' => $this->editing['sender'] ?? null,
            'is_active' => $this->editing['is_active'] ?? true,
            'is_default' => $this->editing['is_default'] ?? false,
            'priority' => (int) ($this->editing['priority'] ?? 10),
            'timeout' => (int) ($this->editing['timeout'] ?? 30),
            'max_per_minute' => (int) ($this->editing['max_per_minute'] ?? 60),
            'description' => $this->editing['description'] ?? null,
            'config' => $this->config,
        ];

        if ($this->editingId === -1) {
            $provider = SmsProvider::create($data);
        } else {
            $provider = SmsProvider::findOrFail($this->editingId);
            $provider->update($data);
        }

        if ($provider->is_default) {
            SmsProvider::where('id', '!=', $provider->id)->update(['is_default' => false]);
        }

        // Keep the settings row's default_provider_id in sync.
        $setting = SmsSetting::firstOrCreate(['id' => 1], ['default_provider_id' => $provider->id]);
        if (!$setting->default_provider_id) {
            $setting->update(['default_provider_id' => $provider->id]);
        }

        $this->editingId = null;
        session()->flash('message', 'Provider saved.');
    }

    public function setDefault(int $id): void
    {
        SmsProvider::where('is_default', true)->update(['is_default' => false]);
        SmsProvider::findOrFail($id)->update(['is_default' => true]);

        $setting = SmsSetting::firstOrCreate(['id' => 1], []);
        $setting->update(['default_provider_id' => $id]);

        session()->flash('message', 'Default provider updated.');
    }

    public function toggleActive(int $id): void
    {
        $p = SmsProvider::findOrFail($id);
        $p->update(['is_active' => !$p->is_active]);
    }

    public function delete(int $id): void
    {
        SmsProvider::findOrFail($id)->delete();
        session()->flash('message', 'Provider deleted.');
    }

    public function refreshCredit(int $id, CreditManager $credits): void
    {
        $provider = SmsProvider::findOrFail($id);
        $this->creditResults[$id] = $credits->refresh($provider);
        session()->flash('message', "Balance for {$provider->name} refreshed.");
    }

    public function render()
    {
        $providers = SmsProvider::with('credit')->orderBy('is_default', 'desc')->orderBy('priority')->paginate(10);
        $driverClass = isset($this->editing['driver']) ? (SmsManager::DRIVERS[$this->editing['driver']] ?? null) : null;
        $fieldDefs = $driverClass ? (new $driverClass())->getConfigFields() : [];

        return view('livewire.admin.sms-provider-manager', [
            'providers' => $providers,
            'drivers' => SmsManager::DRIVERS,
            'fieldDefs' => $fieldDefs,
        ]);
    }
}