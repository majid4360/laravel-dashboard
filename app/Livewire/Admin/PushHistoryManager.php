<?php

namespace App\Livewire\Admin;

use App\Models\PushNotification;
use App\Models\PushRecipient;
use App\Services\Push\PushService;
use Livewire\Component;
use Livewire\WithPagination;

class PushHistoryManager extends Component
{
    use WithPagination;

    public string $filterStatus = '';
    public string $filterType = '';
    public string $search = '';
    public ?int $viewingId = null;

    public function view(int $id): void
    {
        $this->viewingId = $id;
        app(PushService::class)->trackStats($id);
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function resend(int $id): void
    {
        $notification = PushNotification::findOrFail($id);
        $ids = PushRecipient::where('notification_id', $id)->where('status', 'failed')->pluck('subscriber_id')->all();
        $count = app(PushService::class)->send($notification, $ids);
        session()->flash('message', "Retried {$count} failed deliveries.");
    }

    public function delete(int $id): void
    {
        PushNotification::findOrFail($id)->delete();
        session()->flash('message', 'Notification deleted.');
    }

    public function render()
    {
        $notifications = PushNotification::withCount('recipients')
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterType, fn ($q) => $q->where('send_type', $this->filterType))
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%' . $this->search . '%'))
            ->latest()
            ->paginate(15);

        $viewing = null;
        if ($this->viewingId) {
            $viewing = PushNotification::with('recipients.subscriber.user')->find($this->viewingId);
        }

        return view('livewire.admin.push-history-manager', [
            'notifications' => $notifications,
            'viewing' => $viewing,
        ]);
    }
}
