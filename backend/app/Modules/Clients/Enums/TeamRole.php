<?php

namespace App\Modules\Clients\Enums;

/** What a member of a business account may do. The business owner is always Admin. */
enum TeamRole: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case Finance = 'finance';

    /** Abilities of individual (personal) accounts: everything that is not business-only. */
    public const INDIVIDUAL = ['orders.read', 'orders.write', 'addresses', 'wallet.read', 'wallet.write'];

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Operator => 'Operator',
            self::Finance => 'Maliyyə',
        };
    }

    /** @return list<string> */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => ['orders.read', 'orders.write', 'addresses', 'team', 'api_keys', 'invoices', 'wallet.read', 'wallet.write'],
            self::Operator => ['orders.read', 'orders.write', 'addresses'],
            self::Finance => ['orders.read', 'invoices', 'wallet.read', 'wallet.write'],
        };
    }
}
