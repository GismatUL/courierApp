<?php

namespace Tests\Support;

use App\Shared\Sms\SmsGateway;
use PHPUnit\Framework\Assert;

/** Records SMS instead of sending them; codeFor() reads the last one-time code sent to a number. */
class FakeSmsGateway implements SmsGateway
{
    /** @var list<array{phone: string, message: string}> */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    public function codeFor(string $phone): string
    {
        $last = collect($this->sent)->where('phone', $phone)->last();
        Assert::assertNotNull($last, "No SMS was sent to {$phone}.");
        Assert::assertMatchesRegularExpression('/\b(\d{6})\b/', $last['message']);
        preg_match('/\b(\d{6})\b/', $last['message'], $m);

        return $m[1];
    }

    public function countFor(string $phone): int
    {
        return collect($this->sent)->where('phone', $phone)->count();
    }
}
