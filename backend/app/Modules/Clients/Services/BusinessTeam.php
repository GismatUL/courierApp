<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Enums\AccountType;
use App\Modules\Clients\Enums\TeamRole;
use App\Modules\Clients\Models\ClientAccount;
use App\Shared\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Members of a business account. A member is a website account (signs in with its own phone, by SMS or
 * password) that acts for the business: orders, addresses, invoices and the wallet are the business's.
 */
class BusinessTeam
{
    public const LIMIT = 20;

    public function __construct(private readonly SmsGateway $sms) {}

    public function add(ClientAccount $business, string $phone, ?string $name, TeamRole $role): ClientAccount
    {
        $member = DB::transaction(function () use ($business, $phone, $name, $role) {
            ClientAccount::query()->lockForUpdate()->findOrFail($business->id);

            if ($business->members()->count() >= self::LIMIT) {
                throw ValidationException::withMessages(['phone' => __('Komandada ən çox :limit üzv ola bilər.', ['limit' => self::LIMIT])]);
            }

            $existing = ClientAccount::query()->where('phone', $phone)->lockForUpdate()->first();

            if ($existing && ! $this->canJoin($existing, $business)) {
                throw ValidationException::withMessages(['phone' => __('Bu nömrə başqa hesabda istifadə olunur və komandaya əlavə edilə bilməz.')]);
            }

            $member = $existing ?? new ClientAccount(['phone' => $phone, 'type' => AccountType::Business]);
            $member->name ??= $name;
            $member->forceFill(['business_id' => $business->id, 'team_role' => $role])->save();

            return $member;
        });

        $this->sms->send($phone, __(':business sizi Kuryer.net komandasına əlavə etdi. Daxil olmaq üçün kuryer.net/login səhifəsində nömrənizi yazın.', [
            'business' => $business->name ?: 'Biznes hesabı',
        ]));

        return $member;
    }

    public function changeRole(ClientAccount $business, int $memberId, TeamRole $role): ClientAccount
    {
        $member = $business->members()->findOrFail($memberId);
        $member->forceFill(['team_role' => $role])->save();

        return $member;
    }

    /** The member keeps their own (now personal) account but no longer reaches the business's data. */
    public function remove(ClientAccount $business, int $memberId): void
    {
        $member = $business->members()->findOrFail($memberId);
        $member->forceFill(['business_id' => null, 'team_role' => null, 'type' => AccountType::Individual])->save();
        $member->tokens()->delete();
    }

    /** Only a fresh personal account (no orders, not a business, not in another team) can join. */
    private function canJoin(ClientAccount $account, ClientAccount $business): bool
    {
        return $account->id !== $business->id
            && $account->business_id === null
            && $account->type === AccountType::Individual
            && ! DB::table('orders')->where('client_account_id', $account->id)->exists();
    }
}
