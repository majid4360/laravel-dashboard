<?php

namespace App\Events;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Events\Dispatchable;

class SubscriberSubscribed
{
    use Dispatchable;

    public function __construct(public NewsletterSubscriber $subscriber) {}
}

class SubscriberConfirmed
{
    use Dispatchable;

    public function __construct(public NewsletterSubscriber $subscriber) {}
}

class SubscriberUnsubscribed
{
    use Dispatchable;

    public function __construct(public NewsletterSubscriber $subscriber) {}
}

class CampaignStarted
{
    use Dispatchable;

    public function __construct(public NewsletterCampaign $campaign) {}
}

class CampaignCompleted
{
    use Dispatchable;

    public function __construct(public NewsletterCampaign $campaign) {}
}