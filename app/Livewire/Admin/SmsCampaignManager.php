<?php

namespace App\Livewire\Admin;

use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Models\SmsProvider;
use App\Models\SmsTemplate;
use App\SMS\SmsService;
use Livewire\Component;
use Livewire\WithPagination;

class SmsCampaignManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public array $editing = [];
    public bool $creating = false;
    public string $recipientsRaw = '';

    public function create(): void
    {
        $this->creating = true;
        $this->editingId = null;
        $this->editing = [
            'name' => '',
            'provider_id' => SmsProvider::where('is_active', true)->value('id'),
            'template_id' => null,
            'message' => '',
            'type' => 'bulk',
            'scheduled_at' => null,
        ];
        $this->recipientsRaw = '';
    }

    public function cancel(): void
    {
        $this->creating = false;
        $this->editingId = null;
    }

    public function edit(int $id): void
    {
        $campaign = SmsCampaign::findOrFail($id);
        $this->editingId = $id;
        $this->creating = true;
        $this->editing = $campaign->toArray();
    }

    public function updatedEditingTemplateId(): void
    {
        if (!empty($this->editing['template_id'])) {
            $template = SmsTemplate::find($this->editing['template_id']);
            if ($template) {
                $this->editing['message'] = $template->template;
            }
        }
    }

    public function launch(SmsService $sms): void
    {
        $this->validate([
            'editing.name' => 'required|string|max:255',
            'editing.message' => 'required|string',
            'recipientsRaw' => 'required|string',
        ]);

        $recipients = collect(preg_split('/[\n,;]+/', $this->recipientsRaw))
            ->map(fn ($r) => trim($r))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($recipients)) {
            session()->flash('error', 'No valid recipients provided.');
            return;
        }

        $campaign = SmsCampaign::create([
            'name' => $this->editing['name'],
            'provider_id' => $this->editing['provider_id'] ?? null,
            'template_id' => $this->editing['template_id'] ?? null,
            'message' => $this->editing['message'],
            'type' => $this->editing['type'] ?? 'bulk',
            'status' => 'sending',
            'recipients_count' => count($recipients),
            'scheduled_at' => $this->editing['scheduled_at'] ?? null,
        ]);

        foreach ($recipients as $phone) {
            SmsCampaignRecipient::create([
                'campaign_id' => $campaign->id,
                'phone' => $phone,
                'status' => 'pending',
            ]);
        }

        // Dispatch sends
        foreach ($recipients as $phone) {
            try {
                $log = $sms->send($phone, $campaign->message, [
                    'provider_id' => $campaign->provider_id,
                    'campaign_id' => $campaign->id,
                ]);
                SmsCampaignRecipient::where('campaign_id', $campaign->id)
                    ->where('phone', $phone)
                    ->update([
                        'status' => $log->status,
                        'message_id' => $log->message_id,
                        'error' => $log->error,
                        'sent_at' => $log->sent_at,
                    ]);
            } catch (\Throwable $e) {
                SmsCampaignRecipient::where('campaign_id', $campaign->id)
                    ->where('phone', $phone)
                    ->update(['status' => 'failed', 'error' => $e->getMessage()]);
                $campaign->increment('failed_count');
            }
        }

        $campaign->status = 'completed';
        $campaign->completed_at = now();
        $campaign->save();

        $this->creating = false;
        $this->editingId = null;
        $this->recipientsRaw = '';
        session()->flash('message', "Campaign '{$campaign->name}' launched to " . count($recipients) . ' recipients.');
    }

    public function delete(int $id): void
    {
        SmsCampaign::findOrFail($id)->recipients()->delete();
        SmsCampaign::findOrFail($id)->delete();
        session()->flash('message', 'Campaign deleted.');
    }

    public function render()
    {
        return view('livewire.admin.sms-campaign-manager', [
            'campaigns' => SmsCampaign::with(['provider', 'template'])->latest()->paginate(10),
            'providers' => SmsProvider::where('is_active', true)->get(),
            'templates' => SmsTemplate::where('is_active', true)->get(),
        ]);
    }
}