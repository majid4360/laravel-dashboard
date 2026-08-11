<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use Livewire\Component;

class CacheSchedule extends Component
{
    use CacheActions;

    public bool $enabled = true;
    public string $frequency = 'hourly';
    public string $customCron = '';
    public array $actions = ['clear_expired'];

    public function mount(): void
    {
        $s = $this->cache()->settings();
        $this->enabled = ($s['enable_automatic_cleanup'] ?? '1') === '1';
        $this->frequency = $s['cleanup_frequency'] ?? 'hourly';
        $this->customCron = $s['cleanup_custom_cron'] ?? '';
        $this->actions = json_decode($s['cleanup_actions'] ?? '["clear_expired"]', true) ?: ['clear_expired'];
    }

    public function save(): void
    {
        if ($this->failIfNotAllowed('scheduled')) {
            return;
        }
        $this->cache()->setSetting('enable_automatic_cleanup', $this->enabled ? '1' : '0');
        $this->cache()->setSetting('cleanup_frequency', $this->frequency);
        $this->cache()->setSetting('cleanup_custom_cron', $this->customCron);
        $this->cache()->setSetting('cleanup_actions', json_encode($this->actions));
        $this->toast('Cleanup schedule saved.');
    }

    public function runNow(): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $this->cache()->runScheduledTick();
        $this->cache()->setSetting('last_cleanup_at', now()->toDateTimeString());
        $this->toast('Cleanup executed.');
    }

    public function render()
    {
        return view('livewire.admin.cache.cache-schedule');
    }
}
