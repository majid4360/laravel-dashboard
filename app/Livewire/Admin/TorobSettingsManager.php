<?php

namespace App\Livewire\Admin;

use App\Models\TorobShopSetting;
use App\Models\TorobSyncLog;
use App\Services\Torob\TorobTokenService;
use Livewire\Component;

class TorobSettingsManager extends Component
{
    public bool $integrationEnabled = false;
    public string $tokenVersion = '1';
    public int $pageSize = 100;
    public string $productSort = 'date_added_desc';
    public bool $ordersSyncEnabled = false;
    public string $webhookToken = '';
    public string $activeTab = 'settings';
    public ?string $generatedToken = null;

    public function mount(): void
    {
        $s = TorobShopSetting::current();

        $this->integrationEnabled = (bool) $s->integration_enabled;
        $this->tokenVersion = (string) ($s->token_version ?: '1');
        $this->pageSize = (int) ($s->page_size ?: 100);
        $this->productSort = (string) ($s->product_sort ?: 'date_added_desc');
        $this->ordersSyncEnabled = (bool) $s->orders_sync_enabled;
        $this->webhookToken = (string) ($s->webhook_token ?: '');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function save(): void
    {
        $this->validate([
            'pageSize' => 'integer|min:1|max:100',
            'productSort' => 'in:date_added_desc,date_updated_desc',
            'webhookToken' => 'nullable|string|max:255',
        ]);

        $s = TorobShopSetting::current();
        $s->update([
            'integration_enabled' => $this->integrationEnabled,
            'token_version' => $this->tokenVersion,
            'page_size' => $this->pageSize,
            'product_sort' => $this->productSort,
            'orders_sync_enabled' => $this->ordersSyncEnabled,
            'webhook_token' => trim($this->webhookToken),
        ]);

        session()->flash('message', 'Torob settings saved.');
    }

    /** Live-regenerate the local test token bound to the current host. */
    public function generateToken(TorobTokenService $tokens): void
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $this->generatedToken = $tokens->issueDevToken($host, 3600);
    }

    public function render()
    {
        return view('livewire.admin.torob-settings-manager', [
            'recentLogs' => TorobSyncLog::latest()->limit(10)->get(),
        ]);
    }
}