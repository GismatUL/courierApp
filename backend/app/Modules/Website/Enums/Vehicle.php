<?php

namespace App\Modules\Website\Enums;

/** Vehicle classes the website offers (frontend lib/pricing.ts VEHICLES). */
enum Vehicle: string
{
    case Foot = 'foot';
    case Moto = 'moto';
    case Car = 'car';
    case Truck = 'truck';

    public function label(): string
    {
        return match ($this) {
            self::Foot => 'Piyada',
            self::Moto => 'Moto',
            self::Car => 'Avtomobil',
            self::Truck => 'Yük maşını',
        };
    }
}
