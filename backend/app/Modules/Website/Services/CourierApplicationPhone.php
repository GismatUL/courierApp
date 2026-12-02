<?php

namespace App\Modules\Website\Services;

use App\Modules\Clients\Enums\OtpPurpose;
use App\Modules\Clients\Services\OneTimeCodes;
use App\Modules\Website\Models\CourierApplication;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;

/** SMS confirmation of a courier applicant's phone (through the Clients module's one-time codes). */
class CourierApplicationPhone
{
    public function __construct(private readonly OneTimeCodes $codes) {}

    /** After a new application. A code still within its resend window is simply kept. */
    public function sendAfterApplying(CourierApplication $application): void
    {
        try {
            $this->codes->send($application->phone, OtpPurpose::CourierApplication);
        } catch (ThrottleRequestsException) {
            // The applicant applied twice within 45 s; the previous code is still valid.
        }
    }

    /** Only numbers with a recent unconfirmed application get a code; others get the same answer and no SMS. */
    public function resend(string $phone): void
    {
        if (CourierApplication::awaitingVerification($phone)->exists()) {
            $this->codes->send($phone, OtpPurpose::CourierApplication);
        }
    }

    public function verify(string $phone, string $code): CourierApplication
    {
        $application = CourierApplication::awaitingVerification($phone)->first();

        if ($application === null) {
            throw ValidationException::withMessages(['code' => __('Kod yanlışdır və ya vaxtı bitib.')]);
        }

        $this->codes->verify($phone, OtpPurpose::CourierApplication, $code);
        $application->forceFill(['phone_verified_at' => now()])->save();

        return $application;
    }
}
