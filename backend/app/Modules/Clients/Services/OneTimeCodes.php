<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Enums\OtpPurpose;
use App\Modules\Clients\Models\OtpCode;
use App\Shared\Sms\SmsGateway;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 6-digit SMS codes. Only an HMAC of the code is stored; a code lives 5 minutes, allows 5 wrong tries,
 * and a new one replaces the previous. One send per 45 s (the resend timer of frame 10) and 5 per hour per number.
 */
class OneTimeCodes
{
    public const LENGTH = 6;

    public const TTL_MINUTES = 5;

    public const RESEND_SECONDS = 45;

    public const MAX_PER_HOUR = 5;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private readonly SmsGateway $sms) {}

    public function send(string $phone, OtpPurpose $purpose): void
    {
        $this->ensureCanSend($phone, $purpose);

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($phone, $purpose, $code) {
            $this->pending($phone, $purpose)->update(['consumed_at' => now()]);

            OtpCode::create([
                'phone' => $phone,
                'purpose' => $purpose,
                'code_hash' => $this->hash($phone, $purpose, $code),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);
        });

        $this->sms->send($phone, __('Kuryer.net təsdiq kodu: :code. Kodu heç kimə deməyin.', ['code' => $code]));
    }

    /** Consumes the code or throws one generic validation error on "code" (wrong, expired, used up). */
    public function verify(string $phone, OtpPurpose $purpose, string $code): void
    {
        $valid = DB::transaction(function () use ($phone, $purpose, $code) {
            $otp = $this->pending($phone, $purpose)->where('expires_at', '>', now())->latest('id')->lockForUpdate()->first();

            if ($otp === null || $otp->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! hash_equals($otp->code_hash, $this->hash($phone, $purpose, $code))) {
                $otp->increment('attempts');

                return false;
            }

            $otp->update(['consumed_at' => now()]);

            return true;
        });

        if (! $valid) {
            throw ValidationException::withMessages(['code' => __('Kod yanlışdır və ya vaxtı bitib.')]);
        }
    }

    private function ensureCanSend(string $phone, OtpPurpose $purpose): void
    {
        $recent = OtpCode::query()->where('phone', $phone)->where('created_at', '>', now()->subHour());
        $last = (clone $recent)->where('purpose', $purpose)->latest('id')->value('created_at');
        $wait = $last ? self::RESEND_SECONDS - (int) $last->diffInSeconds(now()) : 0;

        if ($wait <= 0 && $recent->count() >= self::MAX_PER_HOUR) {
            $wait = (int) ceil(now()->diffInSeconds((clone $recent)->oldest('id')->value('created_at')->addHour()));
        }

        if ($wait > 0) {
            throw new ThrottleRequestsException(
                __('Yeni kod üçün :seconds saniyə gözləyin.', ['seconds' => $wait]),
                headers: ['Retry-After' => $wait],
            );
        }
    }

    private function pending(string $phone, OtpPurpose $purpose)
    {
        return OtpCode::query()->where('phone', $phone)->where('purpose', $purpose)->whereNull('consumed_at');
    }

    private function hash(string $phone, OtpPurpose $purpose, string $code): string
    {
        return hash_hmac('sha256', "{$purpose->value}|{$phone}|{$code}", (string) config('app.key'));
    }
}
