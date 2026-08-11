<?php

namespace App\Livewire\Admin;

use App\Models\PushNotification;
use App\Models\PushSubscriber;
use App\Models\PushTemplate;
use App\Models\Role;
use App\Models\User;
use App\Services\Push\PushService;
use Livewire\Component;

class PushComposer extends Component
{
    public string $title = '';
    public string $message = '';
    public ?string $image = null;
    public ?string $icon = null;
    public ?string $badge = null;
    public string $url = '/';
    public string $priority = 'normal';
    public int $ttl = 86400;
    public array $buttons = [];
    public ?int $templateId = null;

    // targeting
    public string $target = 'everyone';
    public array $selectedRoles = [];
    public array $selectedUsers = [];
    public ?string $country = null;
    public ?string $language = null;
    public ?string $deviceType = null;
    public array $preferenceKeys = [];

    // scheduling
    public string $scheduleType = 'immediate';
    public ?string $scheduledAt = null;
    public string $scheduleCron = '';

    public const PRIORITIES = ['very-low' => 'Very Low', 'low' => 'Low', 'normal' => 'Normal', 'high' => 'High'];
    public const TARGETS = [
        'everyone' => 'Everyone',
        'guests' => 'Guests',
        'logged_in' => 'Logged-in Users',
        'customers' => 'Customers',
        'vip_customers' => 'VIP Customers',
        'selected_customers' => 'Selected Customers',
        'by_role' => 'By Role',
        'by_country' => 'By Country',
        'by_language' => 'By Language',
        'by_device' => 'By Device',
        'by_preference' => 'By Preference',
    ];

    public function loadTemplate(int $id): void
    {
        $template = PushTemplate::findOrFail($id);
        $this->title = $template->title;
        $this->message = $template->message;
        $this->image = $template->image;
        $this->icon = $template->icon;
        $this->badge = $template->badge;
        $this->url = $template->url ?? '/';
        $this->priority = $template->priority;
        $this->ttl = $template->ttl ?? 86400;
        $this->buttons = $template->action_buttons ?? [];
    }

    public function addButton(): void
    {
        $this->buttons[] = ['label' => '', 'url' => ''];
    }

    public function removeButton(int $index): void
    {
        unset($this->buttons[$index]);
        $this->buttons = array_values($this->buttons);
    }

    public function send(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        $subscriberIds = $this->resolveTarget();

        $notification = PushNotification::create([
            'template_id' => $this->templateId,
            'title' => $this->title,
            'message' => $this->message,
            'image' => $this->image,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'url' => $this->url ?: '/',
            'action_buttons' => array_values(array_filter($this->buttons, fn ($b) => trim($b['label'] ?? '') !== '')),
            'priority' => $this->priority,
            'ttl' => $this->ttl,
            'send_type' => 'manual',
            'target' => [
                'target' => $this->target,
                'roles' => $this->selectedRoles,
                'users' => $this->selectedUsers,
                'country' => $this->country,
                'language' => $this->language,
                'device_type' => $this->deviceType,
                'preferences' => $this->preferenceKeys,
            ],
            'status' => 'draft',
        ]);

        if ($this->scheduleType === 'immediate') {
            $count = app(PushService::class)->send($notification, $subscriberIds);
            session()->flash('message', "Notification sent to {$count} subscribers.");
        } else {
            $notification->update([
                'status' => 'scheduled',
                'scheduled_at' => $this->scheduleType === 'specific_date' && $this->scheduledAt ? $this->scheduledAt : now(),
            ]);
            session()->flash('message', 'Notification scheduled.');
        }

        $this->resetForm();
    }

    private function resolveTarget(): array
    {
        $query = PushSubscriber::where('status', 'active');

        switch ($this->target) {
            case 'guests':
                $query->whereNull('user_id');
                break;
            case 'logged_in':
                $query->whereNotNull('user_id');
                break;
            case 'customers':
                $query->whereHas('user', fn ($q) => $q->whereHas('role', fn ($rq) => $rq->where('slug', 'customer')));
                break;
            case 'vip_customers':
                $query->whereHas('user', fn ($q) => $q->whereHas('role', fn ($rq) => $rq->where('slug', 'vip')));
                break;
            case 'selected_customers':
                $query->whereIn('user_id', $this->selectedUsers);
                break;
            case 'by_role':
                $query->whereHas('user', fn ($q) => $q->whereHas('role', fn ($rq) => $rq->whereIn('slug', $this->selectedRoles)));
                break;
            case 'by_country':
                $query->where('country', $this->country);
                break;
            case 'by_language':
                $query->where('language', $this->language);
                break;
            case 'by_device':
                $query->where('device_type', $this->deviceType);
                break;
            case 'by_preference':
                $query->whereHas('preferences', function ($q) {
                    foreach ($this->preferenceKeys as $key) {
                        $q->where($key, true);
                    }
                });
                break;
        }

        return $query->pluck('id')->all();
    }

    private function resetForm(): void
    {
        $this->title = '';
        $this->message = '';
        $this->image = null;
        $this->icon = null;
        $this->badge = null;
        $this->url = '/';
        $this->priority = 'normal';
        $this->ttl = 86400;
        $this->buttons = [];
        $this->templateId = null;
        $this->target = 'everyone';
        $this->selectedRoles = [];
        $this->selectedUsers = [];
        $this->country = null;
        $this->language = null;
        $this->deviceType = null;
        $this->preferenceKeys = [];
        $this->scheduleType = 'immediate';
        $this->scheduledAt = null;
    }

    public function render()
    {
        $templates = PushTemplate::where('is_active', true)->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();
        $users = User::orderBy('name')->take(50)->get();
        $countries = PushSubscriber::whereNotNull('country')->distinct()->pluck('country')->values();
        $languages = PushSubscriber::whereNotNull('language')->distinct()->pluck('language')->values();

        return view('livewire.admin.push-composer', [
            'templates' => $templates,
            'roles' => $roles,
            'users' => $users,
            'countries' => $countries,
            'languages' => $languages,
            'priorities' => self::PRIORITIES,
            'targets' => self::TARGETS,
            'preferenceLabels' => \App\Models\PushPreference::KEYS,
        ]);
    }
}
