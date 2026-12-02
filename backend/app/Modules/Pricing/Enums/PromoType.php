<?php

namespace App\Modules\Pricing\Enums;

enum PromoType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Faiz',
            self::Fixed => 'Sabit məbləğ',
        };
    }
}
