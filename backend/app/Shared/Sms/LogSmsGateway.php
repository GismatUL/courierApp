<?php

namespace App\Shared\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Development / placeholder gateway: records the SMS in the "sms" log channel (storage/logs/sms-*.log)
 * instead of sending it. That channel ignores LOG_LEVEL, so codes stay readable in Sistem jurnalı.
 */
class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $message): void
    {
        Log::channel('sms')->info('SMS', ['to' => substr($phone, 0, -4).'****', 'message' => $message]);
    }
}
