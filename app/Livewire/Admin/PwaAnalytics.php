<?php

namespace App\Livewire\Admin;

use App\Models\PwaUsage;
use Livewire\Component;
use Livewire\WithPagination;

class PwaAnalytics extends Component
{
    use WithPagination;

    public string $filterEvent = '';
    public string $filterDevice = '';

    public function render()
    {
        $dau = PwaUsage::where('event', 'visit')->where('occurred_at', '>=', now()->startOfDay())->distinct('installation_id')->count('installation_id');
        $mau = PwaUsage::where('event', 'visit')->where('occurred_at', '>=', now()->subMonth())->distinct('installation_id')->count('installation_id');

        $offlineVisits = PwaUsage::where('event', 'offline_visit')->count();
        $offlineOrders = PwaUsage::where('event', 'offline_order')->count();
        $offlinePageViews = PwaUsage::where('event', 'offline_page_view')->count();
        $offlineSearches = PwaUsage::where('event', 'offline_search')->count();
        $syncFailed = PwaUsage::where('event', 'sync_failed')->count();

        // engagement metrics
        $totalVisits = PwaUsage::where('event', 'visit')->count();
        $repeatVisitors = PwaUsage::where('event', 'visit')->whereNotNull('installation_id')
            ->selectRaw('installation_id, count(*) as c')->groupBy('installation_id')->havingRaw('count(*) > 1')->get()->count();
        $avgSessionsPerUser = PwaUsage::where('event', 'visit')->whereNotNull('installation_id')->count('installation_id')
            ? round($totalVisits / max(1, PwaUsage::where('event', 'visit')->whereNotNull('installation_id')->distinct('installation_id')->count('installation_id')), 1)
            : 0;

        // device breakdown
        $devices = PwaUsage::selectRaw('device_type, count(*) as c')->whereNotNull('device_type')->groupBy('device_type')->orderByDesc('c')->get();
        $os = PwaUsage::selectRaw('os, count(*) as c')->whereNotNull('os')->groupBy('os')->orderByDesc('c')->get();
        $browsers = PwaUsage::selectRaw('browser, count(*) as c')->whereNotNull('browser')->groupBy('browser')->orderByDesc('c')->get();
        $countries = PwaUsage::selectRaw('country, count(*) as c')->whereNotNull('country')->groupBy('country')->orderByDesc('c')->get();
        $languages = PwaUsage::selectRaw('language, count(*) as c')->whereNotNull('language')->groupBy('language')->orderByDesc('c')->get();
        $resolutions = PwaUsage::selectRaw('screen_resolution, count(*) as c')->whereNotNull('screen_resolution')->groupBy('screen_resolution')->orderByDesc('c')->get();

        $events = PwaUsage::selectRaw('event, count(*) as c')
            ->when($this->filterEvent, fn ($q) => $q->where('event', $this->filterEvent))
            ->when($this->filterDevice, fn ($q) => $q->where('device_type', $this->filterDevice))
            ->groupBy('event')->orderByDesc('c')->paginate(20);

        return view('livewire.admin.pwa-analytics', compact(
            'dau', 'mau', 'offlineVisits', 'offlineOrders', 'offlinePageViews', 'offlineSearches', 'syncFailed',
            'totalVisits', 'repeatVisitors', 'avgSessionsPerUser', 'devices', 'os', 'browsers',
            'countries', 'languages', 'resolutions', 'events'
        ));
    }
}
