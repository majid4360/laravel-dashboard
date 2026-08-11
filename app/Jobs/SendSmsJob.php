<?php

namespace App\Jobs;

use App\SMS\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $to,
        public string $message,
        public array $options = [],
    ) {
    }

    public function handle(SmsService $sms): void
    {
        $sms->send($this->to, $this->message, $this->options);
    }
}