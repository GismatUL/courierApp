<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Enums\OtpPurpose;
use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Website sign-in on the "client" session guard. Phone + password (5 tries a minute per number and address,
 * 20 an hour per number) or an SMS code, which also creates the account on first use.
 */
class ClientAuth
{
    public const GUARD = 'client';

    /** Session key: when the client last proved the phone by SMS (lets them set a new password without the old one). */
    public const OTP_SESSION_KEY = 'client_otp_verified_at';

    /** Session key: fingerprint of the password hash the session started with (ValidateClientSession). */
    public const PASSWORD_SESSION_KEY = 'client_password_fingerprint';

    public function __construct(private readonly OneTimeCodes $codes) {}

    public function loginWithPassword(Request $request, string $phone, string $password): ClientAccount
    {
        $keys = ["client-login:{$phone}|{$request->ip()}" => [5, 60], "client-login:{$phone}" => [20, 3600]];
        $this->ensureNotLockedOut($request, $keys);

        if (! Auth::guard(self::GUARD)->attempt(['phone' => $phone, 'password' => $password, 'status' => true])) {
            foreach ($keys as $key => [, $decay]) {
                RateLimiter::hit($key, $decay);
            }

            // One message for unknown number, wrong password, no password set and deactivated account.
            throw ValidationException::withMessages(['phone' => __('Telefon nömrəsi və ya şifrə yanlışdır.')]);
        }

        array_map(RateLimiter::clear(...), array_keys($keys));

        return $this->startSession($request, Auth::guard(self::GUARD)->user());
    }

    /** Signs in with an SMS code; a new number becomes a new account of the chosen type. */
    public function loginWithCode(Request $request, string $phone, string $code, AccountType $type): array
    {
        $this->codes->verify($phone, OtpPurpose::Login, $code);

        $account = ClientAccount::firstOrCreate(['phone' => $phone], ['type' => $type, 'phone_verified_at' => now()]);
        $created = $account->wasRecentlyCreated;

        if (! $account->status) {
            throw ValidationException::withMessages(['code' => __('Hesabınız deaktiv edilib. Dəstək ilə əlaqə saxlayın.')]);
        }

        $account->phone_verified_at ??= now();
        Auth::guard(self::GUARD)->login($account);
        $this->startSession($request, $account);
        $request->session()->put(self::OTP_SESSION_KEY, now()->getTimestamp());

        return [$account, $created];
    }

    /** Ends the website session only; an admin session in the same browser (shared cookie) stays. */
    public function logout(Request $request): void
    {
        Auth::guard(self::GUARD)->logout();
        $request->session()->forget([self::OTP_SESSION_KEY, self::PASSWORD_SESSION_KEY]);
        $request->session()->migrate(true);
        $request->session()->regenerateToken();
    }

    /** Whether the client proved the phone by SMS in this session within the last 15 minutes. */
    public function recentlyVerifiedBySms(Request $request): bool
    {
        $at = $request->hasSession() ? (int) $request->session()->get(self::OTP_SESSION_KEY, 0) : 0;

        return $at > now()->subMinutes(15)->getTimestamp();
    }

    /** Sets the new password; this session stays signed in, the account's other sessions end, the SMS proof is used up. */
    public function changePassword(Request $request, ClientAccount $account, string $password): void
    {
        $account->update(['password' => $password]);

        if ($request->hasSession()) {
            $request->session()->forget(self::OTP_SESSION_KEY);
            $this->rememberPassword($request, $account);
        }
    }

    private function rememberPassword(Request $request, ClientAccount $account): void
    {
        $request->session()->put(self::PASSWORD_SESSION_KEY, $this->fingerprint($account));
    }

    /** False when the password changed after this session started. A session without a fingerprint gets one (as Sanctum does). */
    public function sessionMatchesPassword(Request $request, ClientAccount $account): bool
    {
        $stored = $request->session()->get(self::PASSWORD_SESSION_KEY);

        if (! is_string($stored)) {
            $this->rememberPassword($request, $account);

            return true;
        }

        return hash_equals($stored, $this->fingerprint($account));
    }

    private function fingerprint(ClientAccount $account): string
    {
        return hash_hmac('sha256', $account->getAuthPassword(), (string) config('app.key'));
    }

    private function startSession(Request $request, ClientAccount $account): ClientAccount
    {
        $request->session()->regenerate();
        $this->rememberPassword($request, $account);
        $account->forceFill(['last_login_at' => now()])->save();

        return $account;
    }

    /** @param array<string, array{int, int}> $keys */
    private function ensureNotLockedOut(Request $request, array $keys): void
    {
        foreach ($keys as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                event(new Lockout($request));
                $seconds = RateLimiter::availableIn($key);

                throw new ThrottleRequestsException(
                    __('Çox sayda cəhd. :seconds saniyə sonra yenidən yoxlayın.', ['seconds' => $seconds]),
                    headers: ['Retry-After' => $seconds],
                );
            }
        }
    }
}
