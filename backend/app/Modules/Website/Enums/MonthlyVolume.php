<?php

namespace App\Modules\Website\Enums;

/** "Aylıq çatdırılma sayı" of the business lead form. */
enum MonthlyVolume: string
{
    case Under30 = 'under_30';
    case From30To300 = '30_300';
    case Over300 = '300_plus';

    public function label(): string
    {
        return match ($this) {
            self::Under30 => '<30',
            self::From30To300 => '30–300',
            self::Over300 => '300+',
        };
    }
}
