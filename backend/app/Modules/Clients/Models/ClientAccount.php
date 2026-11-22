<?php

namespace App\Modules\Clients\Models;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Enums\TeamRole;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
            'team_role' => TeamRole::class,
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

    /** The business account this member acts for. */
    public function business(): BelongsTo
    {
        return $this->belongsTo(self::class, 'business_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(self::class, 'business_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** The account that owns orders, addresses, invoices and the wallet: the business for a member, else itself. */
    public function account(): self
    {
        return $this->business_id ? ($this->business ?? $this) : $this;
    }

    public function accountId(): int
    {
        return $this->business_id ?? $this->id;
    }

    public function isBusiness(): bool
    {
        return $this->account()->type === AccountType::Business;
    }

    /** Owner of a business → Admin; member → their role; personal account → null. */
    public function effectiveRole(): ?TeamRole
    {
        if ($this->business_id) {
            return $this->team_role ?? TeamRole::Operator;
        }

        return $this->type === AccountType::Business ? TeamRole::Admin : null;
    }

    /** @return list<string> */
    public function abilities(): array
    {
        return $this->effectiveRole()?->abilities() ?? TeamRole::INDIVIDUAL;
    }

    public function mayDo(string $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }
}
