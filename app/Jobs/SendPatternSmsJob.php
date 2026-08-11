<?php

namespace App\Jobs;

use App\SMS\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPatternSmsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $patternId,
        public string $to,
        public array $variables,
        public array $options = [],
    ) {
    }

    public function handle(SmsService $sms): void
    {
        $sms->sendPattern($this->patternId, $this->to, $this->variables, $this->options);
    }
}