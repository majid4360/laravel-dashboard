<?php

namespace App\Livewire\Admin;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterPreference;
use App\Models\NewsletterSetting;
use App\Models\NewsletterSubscriber;
use App\Models\NewsletterTag;
use App\Models\NewsletterTemplate;
use App\Models\NewsletterAutomation;
use App\Models\Category;
use App\Models\Product;
use App\Services\Newsletter\AnalyticsService;
use App\Services\Newsletter\AudienceService;
use App\Services\Newsletter\CampaignService;
use App\Services\Newsletter\SubscriberService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Str;

class NewsletterDashboard extends Component
{
    public function render()
    {
        $overview = app(AnalyticsService::class)->dashboardOverview();
        return view('livewire.admin.newsletter-dashboard', $overview);
    }
}

class NewsletterSubscribers extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public array $selected = [];
    public bool $confirmBulkUnsubscribe = false;

    protected $queryString = ['search', 'status'];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function unsubscribe(int $id, SubscriberService $service): void
    {
        $subscriber = NewsletterSubscriber::findOrFail($id);
        $service->setStatus($subscriber, NewsletterSubscriber::STATUS_UNSUBSCRIBED);
        session()->flash('message', "{$subscriber->email} unsubscribed.");
    }

    public function resubscribe(int $id, SubscriberService $service): void
    {
        $subscriber = NewsletterSubscriber::findOrFail($id);
        $service->setStatus($subscriber, NewsletterSubscriber::STATUS_ACTIVE);
        $subscriber->update(['unsubscribed_at' => null]);
        session()->flash('message', "{$subscriber->email} resubscribed.");
    }

    public function bulkUnsubscribe(SubscriberService $service): void
    {
        $subs = NewsletterSubscriber::whereIn('id', $this->selected)->get();
        foreach ($subs as $sub) {
            $service->setStatus($sub, NewsletterSubscriber::STATUS_UNSUBSCRIBED);
        }
        $this->selected = [];
        $this->confirmBulkUnsubscribe = false;
        session()->flash('message', count($subs) . ' subscriber(s) unsubscribed.');
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filename = 'newsletter-subscribers-' . now()->format('Y-m-d-His') . '.csv';
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'first_name', 'last_name', 'status', 'source', 'subscribed_at']);
            NewsletterSubscriber::query()->chunk(500, function ($subs) use ($handle) {
                foreach ($subs as $sub) {
                    fputcsv($handle, [
                        $sub->email, $sub->first_name, $sub->last_name,
                        $sub->status, $sub->source, $sub->subscribed_at?->toDateTimeString(),
                    ]);
                }
            });
            fclose($handle);
        }, $filename);
    }

    public function render()
    {
        $subscribers = NewsletterSubscriber::query()
            ->with('tagsRelation')
            ->when($this->search, fn ($q) => $q->where(fn ($q2) =>
                $q2->where('email', 'like', "%{$this->search}%")
                    ->orWhere('first_name', 'like', "%{$this->search}%")
                    ->orWhere('last_name', 'like', "%{$this->search}%")
            ))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.newsletter-subscribers', [
            'subscribers' => $subscribers,
            'statuses' => [
                NewsletterSubscriber::STATUS_ACTIVE => 'Subscribed',
                NewsletterSubscriber::STATUS_PENDING => 'Pending',
                NewsletterSubscriber::STATUS_UNSUBSCRIBED => 'Unsubscribed',
                NewsletterSubscriber::STATUS_BOUNCED => 'Bounced',
                NewsletterSubscriber::STATUS_SUPPRESSED => 'Suppressed',
            ],
        ]);
    }
}

class NewsletterCampaigns extends Component
{
    use WithPagination;

    public string $status = '';
    protected $queryString = ['status'];

    public function sendNow(int $id, CampaignService $service): void
    {
        $campaign = NewsletterCampaign::findOrFail($id);
        $service->sendNow($campaign);
        session()->flash('message', "Campaign \"{$campaign->name}\" queued for sending.");
    }

    public function pause(int $id, CampaignService $service): void
    {
        $service->pause(NewsletterCampaign::findOrFail($id));
        session()->flash('message', 'Campaign paused.');
    }

    public function resume(int $id, CampaignService $service): void
    {
        $service->resume(NewsletterCampaign::findOrFail($id));
        session()->flash('message', 'Campaign resumed.');
    }

    public function cancel(int $id, CampaignService $service): void
    {
        $service->cancel(NewsletterCampaign::findOrFail($id));
        session()->flash('message', 'Campaign cancelled.');
    }

    public function duplicate(int $id): void
    {
        $src = NewsletterCampaign::findOrFail($id);
        $copy = $src->replicate();
        $copy->name = $src->name . ' (copy)';
        $copy->status = NewsletterCampaign::STATUS_DRAFT;
        $copy->scheduled_at = null;
        $copy->recipient_count = 0;
        $copy->sent_count = 0;
        $copy->save();
        session()->flash('message', 'Campaign duplicated.');
    }

    public function render()
    {
        $campaigns = NewsletterCampaign::query()
            ->with('user')
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.newsletter-campaigns', [
            'campaigns' => $campaigns,
            'statuses' => [
                NewsletterCampaign::STATUS_DRAFT => 'Draft',
                NewsletterCampaign::STATUS_SCHEDULED => 'Scheduled',
                NewsletterCampaign::STATUS_SENDING => 'Sending',
                NewsletterCampaign::STATUS_SENT => 'Sent',
                NewsletterCampaign::STATUS_PAUSED => 'Paused',
                NewsletterCampaign::STATUS_CANCELLED => 'Cancelled',
                NewsletterCampaign::STATUS_FAILED => 'Failed',
            ],
        ]);
    }
}

class NewsletterCampaignEditor extends Component
{
    public ?NewsletterCampaign $campaign = null;
    public string $name = '';
    public string $subject = '';
    public string $previewText = '';
    public string $fromName = '';
    public string $fromEmail = '';
    public string $replyEmail = '';
    public array $audience = [];
    public array $blocks = [];
    public string $scheduledAt = '';
    public bool $editing = false;

    // block-builder state
    public string $newBlockType = 'paragraph';

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->campaign = NewsletterCampaign::findOrFail($id);
            $this->editing = true;
            $this->name = $this->campaign->name;
            $this->subject = $this->campaign->subject;
            $this->previewText = $this->campaign->preview_text ?? '';
            $this->fromName = $this->campaign->from_name ?? '';
            $this->fromEmail = $this->campaign->from_email ?? '';
            $this->replyEmail = $this->campaign->reply_to_email ?? '';
            $this->audience = $this->campaign->audience ?? [];
            $this->blocks = is_array($this->campaign->content) ? $this->campaign->content : (json_decode((string) $this->campaign->content, true) ?: []);
            $this->scheduledAt = $this->campaign->scheduled_at?->format('Y-m-d\TH:i') ?? '';
        } else {
            $this->blocks = [
                ['type' => 'heading', 'data' => ['text' => '', 'level' => 'h2']],
                ['type' => 'paragraph', 'data' => ['text' => '']],
            ];
        }
    }

    public function addBlock(): void
    {
        switch ($this->newBlockType) {
            case 'heading':
                $this->blocks[] = ['type' => 'heading', 'data' => ['text' => '', 'level' => 'h2']];
                break;
            case 'button':
                $this->blocks[] = ['type' => 'button', 'data' => ['label' => 'Learn More', 'url' => '#', 'color' => '#6366f1']];
                break;
            case 'divider':
                $this->blocks[] = ['type' => 'divider', 'data' => []];
                break;
            case 'social':
                $this->blocks[] = ['type' => 'social', 'data' => ['links' => []]];
                break;
            case 'product':
                $this->blocks[] = ['type' => 'product', 'data' => ['product_id' => null, 'show_image' => true, 'show_description' => true, 'show_price' => true]];
                break;
            case 'product_grid':
                $this->blocks[] = ['type' => 'product_grid', 'data' => ['order' => 'latest', 'limit' => 4, 'product_ids' => []]];
                break;
            case 'custom_html':
                $this->blocks[] = ['type' => 'custom_html', 'data' => ['html' => '']];
                break;
            default:
                $this->blocks[] = ['type' => 'paragraph', 'data' => ['text' => '']];
        }
    }

    public function removeBlock(int $index): void
    {
        unset($this->blocks[$index]);
        $this->blocks = array_values($this->blocks);
    }

    public function moveBlockUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->blocks[$index - 1];
            $this->blocks[$index - 1] = $this->blocks[$index];
            $this->blocks[$index] = $tmp;
        }
    }

    public function moveBlockDown(int $index): void
    {
        if ($index < count($this->blocks) - 1) {
            $tmp = $this->blocks[$index + 1];
            $this->blocks[$index + 1] = $this->blocks[$index];
            $this->blocks[$index] = $tmp;
        }
    }

    public function computeAudience(CampaignService $service): void
    {
        // sync a temp-probe: compute directly through the audience service
        $count = app(AudienceService::class)->count($this->audience);
        session()->flash('audience_count', $count);
    }

    public function save(CampaignService $service): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
        ]);

        $content = json_encode($this->blocks);
        $payload = [
            'name' => $this->name,
            'subject' => $this->subject,
            'preview_text' => $this->previewText,
            'from_name' => $this->fromName,
            'from_email' => $this->fromEmail,
            'reply_to_email' => $this->replyEmail,
            'content' => $content,
            'audience' => $this->audience,
            'scheduled_at' => $this->scheduledAt ?: null,
        ];

        if ($this->editing) {
            $this->campaign->update($payload);
        } else {
            $this->campaign = $service->create($payload, auth()->id());
            $this->editing = true;
        }

        session()->flash('message', 'Campaign saved.');
    }

    public function saveAndSchedule(CampaignService $service): void
    {
        $this->save($service);
        $service->schedule($this->campaign, $this->scheduledAt ?: now()->addHour());
        session()->flash('message', 'Campaign scheduled.');
    }

    public function saveAndSend(CampaignService $service): void
    {
        $this->save($service);
        $service->sendNow($this->campaign);
        session()->flash('message', 'Campaign sent.');
    }

    public function render()
    {
        return view('livewire.admin.newsletter-campaign-editor', [
            'tags' => NewsletterTag::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'products' => Product::orderBy('name')->limit(50)->get(),
        ]);
    }
}

class NewsletterTemplates extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';

    public function setCategory(string $cat): void
    {
        $this->category = $cat;
    }

    public function delete(int $id): void
    {
        NewsletterTemplate::findOrFail($id)->delete();
        session()->flash('message', 'Template deleted.');
    }

    public function render()
    {
        $templates = NewsletterTemplate::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->latest()
            ->paginate(12);

        return view('livewire.admin.newsletter-templates', [
            'templates' => $templates,
            'categories' => ['welcome' => 'Welcome', 'new_product' => 'New Product', 'sale' => 'Sale', 'holiday' => 'Holiday', 'discount' => 'Discount', 'newsletter' => 'Newsletter', 'general' => 'General'],
        ]);
    }
}

class NewsletterTemplateEditor extends Component
{
    public ?NewsletterTemplate $template = null;
    public string $name = '';
    public string $subject = '';
    public string $category = 'general';
    public bool $isActive = true;
    public array $blocks = [];
    public bool $editing = false;

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->template = NewsletterTemplate::findOrFail($id);
            $this->editing = true;
            $this->name = $this->template->name;
            $this->subject = $this->template->subject ?? '';
            $this->category = $this->template->category ?? 'general';
            $this->isActive = (bool) $this->template->is_active;
            $this->blocks = is_array($this->template->content) ? $this->template->content : (json_decode((string) $this->template->content, true) ?: []);
        } else {
            $this->blocks = [
                ['type' => 'heading', 'data' => ['text' => '', 'level' => 'h2']],
                ['type' => 'paragraph', 'data' => ['text' => '']],
            ];
        }
    }

    public function addBlock(): void
    {
        $this->blocks[] = match ($this->category) {
            'sale' => ['type' => 'button', 'data' => ['label' => 'Shop the Sale', 'url' => '#', 'color' => '#EF4444']],
            default => ['type' => 'paragraph', 'data' => ['text' => '']],
        };
    }

    public function removeBlock(int $index): void
    {
        unset($this->blocks[$index]);
        $this->blocks = array_values($this->blocks);
    }

    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:255']);

        NewsletterTemplate::updateOrCreate(
            ['id' => $this->template?->id],
            [
                'name' => $this->name,
                'subject' => $this->subject,
                'category' => $this->category,
                'is_active' => $this->isActive,
                'content' => json_encode($this->blocks),
            ]
        );

        session()->flash('message', 'Template saved.');
    }

    public function render()
    {
        return view('livewire.admin.newsletter-template-editor', [
            'categories' => ['welcome' => 'Welcome', 'new_product' => 'New Product', 'sale' => 'Sale', 'holiday' => 'Holiday', 'discount' => 'Discount', 'newsletter' => 'Newsletter', 'general' => 'General'],
        ]);
    }
}

class NewsletterAutomations extends Component
{
    public string $name = '';
    public string $trigger = 'welcome';
    public ?string $subject = null;
    public ?int $templateId = null;
    public array $settings = [];
    public bool $isActive = true;
    public ?NewsletterAutomation $editingAutomation = null;

    public function edit(int $id): void
    {
        $this->editingAutomation = NewsletterAutomation::findOrFail($id);
        $this->name = $this->editingAutomation->name;
        $this->trigger = $this->editingAutomation->trigger;
        $this->subject = $this->editingAutomation->subject;
        $this->templateId = $this->editingAutomation->template_id;
        $this->settings = $this->editingAutomation->settings ?? [];
        $this->isActive = (bool) $this->editingAutomation->is_active;
    }

    public function resetForm(): void
    {
        $this->editingAutomation = null;
        $this->name = '';
        $this->trigger = 'welcome';
        $this->subject = null;
        $this->templateId = null;
        $this->settings = [];
        $this->isActive = true;
    }

    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:255', 'trigger' => 'required|string']);

        NewsletterAutomation::updateOrCreate(
            ['id' => $this->editingAutomation?->id],
            [
                'name' => $this->name,
                'trigger' => $this->trigger,
                'subject' => $this->subject,
                'template_id' => $this->templateId,
                'settings' => $this->settings,
                'is_active' => $this->isActive,
            ]
        );

        $this->resetForm();
        session()->flash('message', 'Automation saved.');
    }

    public function toggle(int $id): void
    {
        $automation = NewsletterAutomation::findOrFail($id);
        $automation->update(['is_active' => !$automation->is_active]);
    }

    public function delete(int $id): void
    {
        NewsletterAutomation::findOrFail($id)->delete();
        session()->flash('message', 'Automation deleted.');
    }

    public function render()
    {
        return view('livewire.admin.newsletter-automations', [
            'automations' => NewsletterAutomation::with('template')->latest()->get(),
            'templates' => NewsletterTemplate::query()->where('is_active', true)->get(),
            'triggers' => NewsletterAutomation::TRIGGERS,
        ]);
    }
}

class NewsletterSettingsManager extends Component
{
    public string $fromName = '';
    public string $fromEmail = '';
    public string $replyEmail = '';
    public bool $queueEnabled = true;
    public int $batchSize = 100;
    public int $ratePerMinute = 60;
    public int $retryAttempts = 3;
    public int $retryDelay = 5;
    public bool $trackOpens = true;
    public bool $trackClicks = true;
    public bool $trackUnsubscribes = true;
    public bool $trackBounces = false;
    public bool $doubleOptIn = true;
    public string $privacyText = '';

    public function mount(): void
    {
        $s = NewsletterSetting::current();
        $this->fromName = $s->from_name ?? '';
        $this->fromEmail = $s->from_email ?? '';
        $this->replyEmail = $s->reply_to_email ?? '';
        $this->queueEnabled = (bool) $s->queue_enabled;
        $this->batchSize = $s->batch_size ?? 100;
        $this->ratePerMinute = $s->rate_per_minute ?? 60;
        $this->retryAttempts = $s->retry_attempts ?? 3;
        $this->retryDelay = $s->retry_delay_minutes ?? 5;
        $this->trackOpens = (bool) $s->track_opens;
        $this->trackClicks = (bool) $s->track_clicks;
        $this->trackUnsubscribes = (bool) $s->track_unsubscribes;
        $this->trackBounces = (bool) $s->track_bounces;
        $this->doubleOptIn = (bool) $s->double_opt_in;
        $this->privacyText = $s->privacy_text ?? '';
    }

    public function save(): void
    {
        NewsletterSetting::current()->update([
            'from_name' => $this->fromName,
            'from_email' => $this->fromEmail,
            'reply_to_email' => $this->replyEmail,
            'queue_enabled' => $this->queueEnabled,
            'batch_size' => $this->batchSize,
            'rate_per_minute' => $this->ratePerMinute,
            'retry_attempts' => $this->retryAttempts,
            'retry_delay_minutes' => $this->retryDelay,
            'track_opens' => $this->trackOpens,
            'track_clicks' => $this->trackClicks,
            'track_unsubscribes' => $this->trackUnsubscribes,
            'track_bounces' => $this->trackBounces,
            'double_opt_in' => $this->doubleOptIn,
            'privacy_text' => $this->privacyText,
        ]);

        session()->flash('message', 'Newsletter settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.newsletter-settings');
    }
}