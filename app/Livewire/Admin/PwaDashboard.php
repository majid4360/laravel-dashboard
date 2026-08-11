<?php

namespace App\Livewire\Admin;

use App\Models\PwaInstallation;
use App\Models\PwaUsage;
use Livewire\Component;

class PwaDashboard extends Component
{
    public function render()
    {
        $totalInstallations = PwaInstallation::count();
        $activeInstallations = PwaInstallation::where('status', 'active')->orWhere('status', 'installed')->count();
        $installRate = $totalInstallations ? 100 : 0;

        $promptAccepted = PwaUsage::where('event', 'prompt_accepted')->count();
        $promptShown = PwaUsage::where('event', 'prompt_shown')->count();
        if ($promptShown) {
            $installRate = round($promptAccepted / $promptShown * 100, 1);
        }

        $dau = PwaUsage::where('event', 'visit')->where('occurred_at', '>=', now()->startOfDay())->count();
        $offlineSessions = PwaUsage::where('event', 'offline_visit')->count();
        $cachedAssets = 0;
        $updateSuccess = PwaUsage::where('event', 'update_success')->count();

        $usageTotal = PwaUsage::count();
        $installGrowth = collect(range(29, 0))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            return [$date->format('M d') => PwaInstallation::whereDate('installed_at', $date)->count()];
        })->reverse();

        $dailyUsage = collect(range(13, 0))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            return [$date->format('M d') => PwaUsage::whereDate('occurred_at', $date)->count()];
        })->reverse();

        $returning = PwaUsage::where('event', 'visit')->where('occurred_at', '>=', now()->subDays(7))
            ->selectRaw('installation_id, count(*) as c')->groupBy('installation_id')->get();

        // device types + OS breakdown
        $devices = PwaUsage::whereNotNull('device_type')->selectRaw('device_type, count(*) as c')->groupBy('device_type')->get();
        $os = PwaUsage::whereNotNull('os')->selectRaw('os, count(*) as c')->groupBy('os')->get();

        return view('livewire.admin.pwa-dashboard', compact(
            'totalInstallations', 'activeInstallations', 'installRate', 'dau',
            'offlineSessions', 'cachedAssets', 'updateSuccess', 'installGrowth',
            'dailyUsage', 'returning', 'devices', 'os'
        ));
    }
}
