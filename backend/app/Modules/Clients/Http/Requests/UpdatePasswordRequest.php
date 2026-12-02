<?php

namespace App\Modules\Clients\Http\Requests;

use App\Modules\Clients\Services\ClientAuth;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Setting or changing the password. The current one is required, except for an account without a
 * password and right after an SMS sign-in ("Şifrəni unutmusunuz?" → SMS → new password).
 */
class UpdatePasswordRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $needsCurrent = $this->user()->hasPassword() && ! app(ClientAuth::class)->recentlyVerifiedBySms($this);

        return [
            'current_password' => $needsCurrent
                ? ['required', 'string', fn (string $attribute, mixed $value, Closure $fail) => Hash::check((string) $value, $this->user()->getAuthPassword())
                    ? null
                    : $fail(__('Cari şifrə yanlışdır.'))]
                : ['nullable'],
            'password' => [
                'required', 'string', 'confirmed', Password::min(8)->letters()->numbers(),
                // bcrypt ignores everything after 72 bytes
                fn (string $attribute, mixed $value, Closure $fail) => strlen((string) $value) > 72 ? $fail(__('Şifrə ən çox 72 bayt ola bilər.')) : null,
            ],
        ];
    }
}
