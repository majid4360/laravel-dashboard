<?php

namespace App\Livewire\Admin\Cache\Concerns;

use App\Services\Cache\CacheManager;

trait CacheActions
{
    protected function cache(): CacheManager
    {
        return app(CacheManager::class);
    }

    protected function can(string $capability): bool
    {
        return $this->cache()->can($capability);
    }

    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    protected function failIfNotAllowed(string $capability): bool
    {
        if ($this->can($capability)) {
            return false;
        }
        $this->toast('You do not have permission to perform this action.', 'error');
        return true;
    }

    protected function toastResult(string $label, array $result): void
    {
        $files = (int) ($result['files_removed'] ?? 0);
        $ms = round((float) ($result['duration_ms'] ?? 0), 1);
        $status = $result['status'] ?? 'success';
        $this->toast("{$label}: {$files} entries removed in {$ms}ms.", $status === 'success' ? 'success' : 'warning');
        $this->dispatch('cache-changed');
    }
}
