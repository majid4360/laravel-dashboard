<?php

namespace App\Livewire\Admin;

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use Livewire\Component;
use Livewire\WithPagination;

class SmsLogManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $type = '';
    public ?int $providerId = null;
    public ?int $templateId = null;
    public ?int $viewingId = null;

    public function view(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'type', 'providerId', 'templateId']);
    }

    public function resend(int $id): void
    {
        $log = SmsLog::findOrFail($id);

        SendSmsJob::dispatch($log->to, $log->message, [
            'provider_id' => $log->provider_id,
            'template_id' => $log->template_id,
        ]);

        session()->flash('message', "SMS to {$log->to} queued for resend.");
    }

    public function delete(int $id): void
    {
        SmsLog::findOrFail($id)->delete();

        session()->flash('message', 'SMS log deleted.');
    }

    public function render()
    {
        $logs = SmsLog::query()
            ->with(['provider', 'template'])
            ->when($this->search, fn ($q) => $q->where(fn ($q) =>
                $q->where('to', 'like', "%{$this->search}%")
                  ->orWhere('message', 'like', "%{$this->search}%")
                  ->orWhere('request_id', 'like', "%{$this->search}%")
            ))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->providerId, fn ($q) => $q->where('provider_id', $this->providerId))
            ->when($this->templateId, fn ($q) => $q->where('template_id', $this->templateId))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.sms-log-manager', [
            'logs' => $logs,
            'providers' => SmsProvider::orderBy('name')->get(),
            'templates' => SmsTemplate::orderBy('name')->get(),
            'viewing' => $this->viewingId ? SmsLog::find($this->viewingId) : null,
            'statuses' => ['pending' => 'Pending', 'sent' => 'Sent', 'delivered' => 'Delivered', 'failed' => 'Failed'],
            'types' => ['text' => 'Text', 'otp' => 'OTP', 'bulk' => 'Bulk', 'campaign' => 'Campaign', 'template' => 'Template'],
        ]);
    }
}