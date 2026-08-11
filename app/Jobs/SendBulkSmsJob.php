<?php

namespace App\Jobs;

use App\SMS\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBulkSmsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public array $recipients,
        public string $message,
        public array $options = [],
    ) {
    }

    public function handle(SmsService $sms): void
    {
        $sms->sendBulk($this->recipients, $this->message, $this->options);
    }
}