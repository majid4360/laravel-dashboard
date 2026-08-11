<?php

namespace App\Livewire\Newsletter;

use App\Models\NewsletterPreference;
use App\Models\NewsletterSubscriber;
use App\Services\Newsletter\SubscriberService;
use Livewire\Component;

class SubscribeForm extends Component
{
    public string $email = '';
    public string $firstName = '';
    public string $lastName = '';
    public bool $gdpr = false;
    public bool $subscribed = false;
    public string $message = '';

    public function subscribe(SubscriberService $service): void
    {
        $this->validate([
            'email' => 'required|email|max:255',
            'gdpr' => 'accepted',
        ]);

        $service->subscribe($this->email, [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'source' => 'public_form',
        ]);

        $settings = \App\Models\NewsletterSetting::current();
        $this->subscribed = true;
        $this->message = ($settings->double_opt_in ?? true)
            ? 'Almost done — check your inbox to confirm your subscription.'
            : 'You are subscribed! Thanks for joining.';
    }

    public function render()
    {
        return view('livewire.newsletter.subscribe-form');
    }
}

class UnsubscribePage extends Component
{
    public ?NewsletterSubscriber $subscriber = null;
    public bool $unsubscribed = false;

    public function mount(string $token): void
    {
        $this->subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();
    }

    public function confirm(SubscriberService $service): void
    {
        $service->unsubscribe($this->subscriber->unsubscribe_token);
        $this->unsubscribed = true;
    }

    public function render()
    {
        return view('livewire.newsletter.unsubscribe-page', [
            'subscriber' => $this->subscriber,
            'unsubscribed' => $this->unsubscribed,
        ]);
    }
}

class PreferencesPage extends Component
{
    public ?NewsletterSubscriber $subscriber = null;
    public array $prefs = [];

    public function mount(string $token): void
    {
        $this->subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();
        if ($this->subscriber) {
            foreach (NewsletterPreference::CATEGORIES as $key => $label) {
                $this->prefs[$key] = (bool) NewsletterPreference::where('subscriber_id', $this->subscriber->id)
                    ->where('category', $key)
                    ->value('enabled');
            }
        }
    }

    public function save(SubscriberService $service): void
    {
        $service->updatePreferences($this->subscriber, $this->prefs);
        session()->flash('message', 'Preferences updated.');
    }

    public function render()
    {
        return view('livewire.newsletter.preferences-page', [
            'subscriber' => $this->subscriber,
            'categories' => NewsletterPreference::CATEGORIES,
        ]);
    }
}