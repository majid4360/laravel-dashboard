<?php

namespace App\Livewire\Admin;

use App\Models\AdminNotification;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = !$this->open;
    }

    public function markAllRead(): void
    {
        AdminNotification::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        $this->open = false;
    }

    public function markRead(int $id): void
    {
        $row = AdminNotification::where('id', $id)->where('user_id', auth()->id())->first();
        if ($row) {
            $row->markRead();
        }
    }

    public function unreadCount(): int
    {
        return AdminNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
    }

    public function render()
    {
        $notifs = AdminNotification::where('user_id', auth()->id())
            ->orderByDesc('created_at')->limit(12)->get();

        return view('livewire.admin.notification-bell', compact('notifs'));
    }
}
