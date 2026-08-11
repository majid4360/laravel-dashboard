<?php

namespace App\Livewire\Admin;

use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\SMS\ShortcodeResolver;
use App\SMS\SmsService;
use Livewire\Component;

class SmsComposer extends Component
{
    public string $to = '';
    public string $message = '';
    public ?int $providerId = null;
    public ?int $templateId = null;
    public string $preview = '';
    public bool $sending = false;

    public function updatedTemplateId(): void
    {
        if ($this->templateId) {
            $template = SmsTemplate::find($this->templateId);
            if ($template) {
                $this->message = $template->template;
                $this->providerId = $template->provider_id ?: $this->providerId;
            }
        }
    }

    public function updatedMessage(): void
    {
        $this->preview = app(ShortcodeResolver::class)->resolve($this->message, [
            'site_name' => config('app.name', 'Site'),
        ]);
    }

    public function sendNow(SmsService $sms): void
    {
        $this->validate([
            'to' => 'required|regex:/^09\d{9}$/',
            'message' => 'required|string',
        ]);

        $this->sending = true;
        try {
            $log = $sms->send($this->to, $this->message, [
                'provider_id' => $this->providerId,
            ]);

            session()->flash('message', $log->status === 'failed'
                ? "Send failed: {$log->error}"
                : "SMS sent to {$this->to} ({$log->status}).");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
        $this->sending = false;
    }

    public function render()
    {
        return view('livewire.admin.sms-composer', [
            'providers' => SmsProvider::where('is_active', true)->get(),
            'templates' => SmsTemplate::where('is_active', true)->get(),
            'shortcodes' => app(ShortcodeResolver::class)->all(),
        ]);
    }
}