<?php

namespace App\Livewire\Admin;

use App\Models\PaymentGateway;
use App\Services\Payments\Gateways\GatewayRegistry;
use Livewire\Component;

class GatewaySettings extends Component
{
    public array $gateways = [];
    public ?int $editingId = null;
    public string $name = '';
    public string $slug = '';
    public bool $isEnabled = false;
    public ?string $description = null;
    public string $sortOrder = '1';
    public bool $tomanToRial = false;
    public bool $directRedirect = false;
    public ?float $minAmount = null;
    public ?float $maxAmount = null;
    public string $apiTerminalId = '';
    public string $apiUsername = '';
    public string $apiPassword = '';
    public bool $testMode = false;

    public function mount(): void { $this->load(); }

    public function load(): void
    {
        $this->gateways = PaymentGateway::orderBy('sort_order')->get()->toArray();
    }

    public function edit(int $id): void
    {
        $g = PaymentGateway::findOrFail($id);
        $this->editingId = $id;
        $this->name = $g->name;
        $this->slug = $g->slug;
        $this->isEnabled = $g->is_enabled;
        $this->description = $g->description;
        $this->sortOrder = (string) $g->sort_order;
        $this->tomanToRial = $g->toman_to_rial;
        $this->directRedirect = $g->direct_redirect;
        $this->minAmount = $g->min_amount;
        $this->maxAmount = $g->max_amount;
        $this->testMode = $g->test_mode;
        $api = $g->api_keys ?? [];
        $this->apiTerminalId = $api['terminal_id'] ?? '';
        $this->apiUsername = $api['username'] ?? '';
        $this->apiPassword = $api['password'] ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:payment_gateways,slug,' . $this->editingId,
            'sortOrder' => 'required|integer|min:1',
        ]);

        $keys = array_filter([
            'terminal_id' => $this->apiTerminalId ?: null,
            'username' => $this->apiUsername ?: null,
            'password' => $this->apiPassword ?: null,
        ], fn ($v) => $v !== null);

        PaymentGateway::findOrFail($this->editingId)->update([
            'name' => $this->name,
            'slug' => $this->slug,
            'is_enabled' => $this->isEnabled,
            'description' => $this->description,
            'sort_order' => $this->sortOrder,
            'toman_to_rial' => $this->tomanToRial,
            'direct_redirect' => $this->directRedirect,
            'min_amount' => $this->minAmount,
            'max_amount' => $this->maxAmount,
            'test_mode' => $this->testMode,
            'api_keys' => $keys,
        ]);

        $this->editingId = null;
        $this->load();
        session()->flash('message', 'Gateway updated.');
    }

    public function testConnection(): string
    {
        if ($this->editingId === null) { return 'No gateway selected.'; }
        $g = PaymentGateway::find($this->editingId);
        $driver = app(GatewayRegistry::class)->driverForGateway($g);
        return $driver->validateSettings(array_merge($g->api_keys ?? [], [
            'test_mode' => $g->test_mode, 'toman_to_rial' => $g->toman_to_rial,
        ])) ? 'Connection configuration valid.' : 'Invalid configuration – check credentials.';
    }

    public function render()
    {
        return view('livewire.admin.gateway-settings');
    }
}
