<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheNotification;
use Livewire\Component;

class CacheNotifications extends Component
{
    use CacheActions;

    public function markRead(int $id): void
    {
        CacheNotification::findOrFail($id)->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        CacheNotification::whereNull('read_at')->update(['read_at' => now()]);
    }

    public function delete(int $id): void
    {
        if ($this->failIfNotAllowed('manage')) {
            return;
        }
        CacheNotification::findOrFail($id)->delete();
    }

    public function render()
    {
        $notifications = CacheNotification::latest()->paginate(20);
        $unread = CacheNotification::whereNull('read_at')->count();
        return view('livewire.admin.cache.cache-notifications', compact('notifications', 'unread'));
    }
}
