<?php

namespace App\Modules\Clients\Models;

use App\Modules\Clients\Enums\AccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/** A website account (guard "client"). Separate from staff users; signs in with phone + password or an SMS code. */
#[Fillable(['type', 'name', 'phone', 'email', 'password', 'notifications', 'status', 'phone_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class ClientAccount extends Authenticatable
{
    use HasApiTokens;

    public const NOTIFICATIONS = ['sms' => true, 'email' => true, 'promo' => false];

    protected $attributes = ['type' => 'individual', 'status' => true, 'notifications' => '{"sms": true, "email": true, "promo": false}'];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'password' => 'hashed',
            'notifications' => 'array',
            'status' => 'boolean',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** Accounts created by SMS sign-in have no password: an empty hash never matches (and keeps Sanctum's session check typed). */
    public function getAuthPassword(): string
    {
        return (string) $this->password;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(ClientAddress::class);
    }
}
