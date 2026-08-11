<?php

namespace App\Livewire\Admin;

use App\Models\SmsBatch;
use App\Models\SmsLog;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\SMS\CreditManager;
use App\SMS\SmsManager;
use Livewire\Component;

class SmsDashboard extends Component
{
    public ?int $refreshProviderId = null;
    public array $creditResults = [];
    public bool $loadingCredit = false;

    public function refreshProviders(CreditManager $credits): void
    {
        $this->loadingCredit = true;
        $this->creditResults = $credits->refreshAll();
        $this->loadingCredit = false;
        session()->flash('message', 'Provider credit balances refreshed.');
    }

    public function refreshProvider(int $id, CreditManager $credits): void
    {
        $this->refreshProviderId = $id;
        $provider = SmsProvider::findOrFail($id);
        $this->creditResults[$id] = $credits->refresh($provider);
        $this->refreshProviderId = null;
        session()->flash('message', "Balance for {$provider->name} refreshed.");
    }

    public function render()
    {
        $todayLogs = SmsLog::whereDate('created_at', now()->today())->count();
        $todayFailed = SmsLog::whereDate('created_at', now()->today())->where('status', 'failed')->count();

        return view('livewire.admin.sms-dashboard', [
            'providers' => SmsProvider::orderBy('is_default', 'desc')->orderBy('priority')->get(),
            'totalSends' => SmsLog::count(),
            'totalFailed' => SmsLog::where('status', 'failed')->count(),
            'totalTemplates' => SmsTemplate::count(),
            'activeProviders' => SmsProvider::where('is_active', true)->count(),
            'todayLogs' => $todayLogs,
            'todayFailed' => $todayFailed,
            'todaySuccess' => $todayLogs - $todayFailed,
            'recentLogs' => SmsLog::with('provider')->latest()->take(10)->get(),
            'recentBatches' => SmsBatch::with('provider')->latest()->take(5)->get(),
            'drivers' => SmsManager::DRIVERS,
        ]);
    }
}