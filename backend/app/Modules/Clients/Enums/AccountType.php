<?php

namespace App\Modules\Clients\Enums;

/** "Fərdi" / "Biznes" of the website login. */
enum AccountType: string
{
    case Individual = 'individual';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Fərdi',
            self::Business => 'Biznes',
        };
    }
}
