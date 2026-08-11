<?php

namespace App\Console\Commands;

use App\SMS\SmsService;
use Illuminate\Console\Command;

class SmsSendCommand extends Command
{
    protected $signature = 'sms:send {to : Recipient phone number} {message : SMS text content} {--provider= : Provider ID} {--pattern= : Pattern ID for OTP sends}';

    protected $description = 'Send a single SMS message';

    public function handle(SmsService $sms): int
    {
        $to = $this->argument('to');
        $message = $this->argument('message');
        $providerId = $this->option('provider');
        $pattern = $this->option('pattern');

        try {
            if ($pattern) {
                $variables = json_decode($message, true);
                if (!is_array($variables)) {
                    $this->error('For --pattern sends, the message must be a JSON object of variables, e.g. {"code":"12345"}.');
                    return self::FAILURE;
                }
                $log = $sms->sendPattern($pattern, $to, $variables, $providerId ? ['provider_id' => $providerId] : []);
            } else {
                $log = $sms->send($to, $message, $providerId ? ['provider_id' => $providerId] : []);
            }
        } catch (\Throwable $e) {
            $this->error("Send failed: {$e->getMessage()}");
            return self::FAILURE;
        }

        $this->info("SMS {$log->status} to {$to} [request: {$log->request_id}]. MessageId: " . ($log->message_id ?: 'n/a'));
        if ($log->status === 'failed') {
            $this->error("Error: {$log->error}");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}