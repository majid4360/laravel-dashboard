<?php

namespace App\Livewire\Admin\Cache;

use App\Livewire\Admin\Cache\Concerns\CacheActions;
use App\Models\CacheLog;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CacheLogs extends Component
{
    use CacheActions, WithPagination;

    public string $search = '';
    public string $action = '';
    public string $status = '';

    protected $queryString = ['search', 'action', 'status'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function export(): StreamedResponse
    {
        if ($this->failIfNotAllowed('export')) {
            return response()->streamDownload(fn () => '', 'denied.csv');
        }

        $logs = CacheLog::query()
            ->with('user')
            ->when($this->action, fn ($q, $a) => $q->where('action', $a))
            ->when($this->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->limit(5000)
            ->get();

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'User', 'Action', 'Cache Type', 'Status', 'Duration (ms)', 'Files Removed', 'Size Removed', 'IP']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->created_at?->toDateTimeString(),
                    $log->user?->name ?? 'System',
                    $log->action,
                    $log->cache_type,
                    $log->status,
                    $log->duration_ms,
                    $log->files_removed,
                    $log->size_removed,
                    $log->ip_address,
                ]);
            }
            fclose($out);
        }, 'cache-logs.csv', ['Content-Type' => 'text/csv']);
    }

    public function clearLogs(): void
    {
        if ($this->failIfNotAllowed('clear')) {
            return;
        }
        $count = CacheLog::count();
        DB::table('cache_logs')->truncate();
        $this->toast("Cleared {$count} log entries.");
    }

    public function render()
    {
        $logs = CacheLog::query()
            ->with('user')
            ->when($this->search, fn ($q, $s) => $q->where('cache_type', 'like', '%' . $s . '%'))
            ->when($this->action, fn ($q, $a) => $q->where('action', $a))
            ->when($this->status, fn ($q, $st) => $q->where('status', $st))
            ->latest()
            ->paginate(20);

        $actions = CacheLog::select('action')->distinct()->orderBy('action')->pluck('action');
        $statuses = CacheLog::select('status')->distinct()->orderBy('status')->pluck('status');

        return view('livewire.admin.cache.cache-logs', compact('logs', 'actions', 'statuses'));
    }
}
