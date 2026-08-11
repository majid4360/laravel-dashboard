<?php

namespace App\Livewire\Admin;

use App\Models\PushNotification;
use App\Models\PushRecipient;
use App\Models\PushSubscriber;
use Livewire\Component;

class PushDashboard extends Component
{
    public function render()
    {
        $totalSubscribers = PushSubscriber::count();
        $activeSubscribers = PushSubscriber::where('status', 'active')->count();
        $sentToday = PushNotification::where('sent_at', '>=', now()->startOfDay())->count();
        $pendingScheduled = PushNotification::where('status', 'scheduled')->count();
        $failedRecipients = PushRecipient::where('status', 'failed')->count();

        // click rate across delivered
        $delivered = PushRecipient::whereNotNull('delivered_at')->count();
        $clicked = PushRecipient::whereNotNull('clicked_at')->count();
        $clickRate = $delivered ? round($clicked / $delivered * 100, 1) : 0;
        $deliveryRate = $totalSubscribers ? round(PushRecipient::whereNotNull('delivered_at')->count() / max(1, PushRecipient::count()) * 100, 1) : 0;

        // subscriber growth last 30 days
        $growth = collect(range(0, 29))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            return [$date->format('M d') => PushSubscriber::whereDate('subscribed_at', $date)->count()];
        })->reverse();

        // notifications last 14 days
        $activity = collect(range(0, 13))->mapWithKeys(function ($i) {
            $date = now()->subDays($i);
            return [$date->format('M d') => PushNotification::whereDate('sent_at', $date)->count()];
        })->reverse();

        // performance by notification
        $recent = PushNotification::withCount('recipients')
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($n) {
                $clicked = PushRecipient::where('notification_id', $n->id)->whereNotNull('clicked_at')->count();
                $delivered = PushRecipient::where('notification_id', $n->id)->whereNotNull('delivered_at')->count();
                return [
                    'title' => $n->title,
                    'sent' => $n->recipients_count,
                    'clicked' => $clicked,
                    'click_rate' => $delivered ? round($clicked / $delivered * 100, 1) : 0,
                ];
            });

        // top by clicks
        $top = $recent->sortByDesc('clicked')->take(5)->values();

        return view('livewire.admin.push-dashboard', compact(
            'totalSubscribers', 'activeSubscribers', 'sentToday', 'pendingScheduled',
            'failedRecipients', 'clickRate', 'deliveryRate', 'growth', 'activity',
            'recent', 'top'
        ));
    }
}
