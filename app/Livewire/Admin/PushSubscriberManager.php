<?php

namespace App\Livewire\Admin;

use App\Models\PushSubscriber;
use App\Services\Push\PushService;
use Livewire\Component;
use Livewire\WithPagination;

class PushSubscriberManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterDevice = '';
    public ?int $viewingId = null;
    public string $testTitle = '';
    public string $testMessage = '';
    public ?string $result = null;

    public function toggleStatus(int $id): void
    {
        $subscriber = PushSubscriber::findOrFail($id);
        $subscriber->update(['status' => $subscriber->status === 'active' ? 'disabled' : 'active']);
    }

    public function delete(int $id): void
    {
        PushSubscriber::findOrFail($id)->delete();
    }

    public function view(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function sendTest(int $id): void
    {
        $result = app(PushService::class)->sendTestToSubscriber(
            $id,
            $this->testTitle ?: 'Test Notification',
            $this->testMessage ?: 'This is a test push notification.'
        );

        $this->result = $result['ok'] ? 'Test notification sent successfully.' : 'Failed: ' . ($result['error'] ?? 'Unknown error');
        if (!empty($result['simulated'])) {
            $this->result .= ' (simulated)';
        }
    }

    public function render()
    {
        $subscribers = PushSubscriber::with('user', 'preferences')
            ->when($this->search, fn ($q) => $q->where(function ($sq) {
                $sq->where('device_name', 'like', '%' . $this->search . '%')
                    ->orWhere('browser', 'like', '%' . $this->search . '%')
                    ->orWhere('country', 'like', '%' . $this->search . '%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%' . $this->search . '%'));
            }))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterDevice, fn ($q) => $q->where('device_type', $this->filterDevice))
            ->latest()
            ->paginate(15);

        $viewing = $this->viewingId ? PushSubscriber::with('user', 'preferences', 'recipients.notification')->find($this->viewingId) : null;

        return view('livewire.admin.push-subscriber-manager', [
            'subscribers' => $subscribers,
            'viewing' => $viewing,
        ]);
    }
}
