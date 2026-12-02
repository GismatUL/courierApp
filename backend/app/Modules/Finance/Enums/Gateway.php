<?php

namespace App\Modules\Finance\Enums;

/** Spec §8.1 gateway, without the template's bKash / Rocket / Nagad (spec §13.3). */
enum Gateway: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Pos = 'pos';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Nağd',
            self::Bank => 'Bank',
            self::Pos => 'POS',
            self::Card => 'Kart',
        };
    }

    /** Azerbaijani banks for the "Bank" field (spec §8.1 replaces the template's BB / DBBL / IB). */
    public const BANKS = [
        'ABB', 'AccessBank', 'AFB Bank', 'Azər Türk Bank', 'Bank Avrasiya', 'Bank of Baku', 'Bank Respublika',
        'Expressbank', 'Kapital Bank', 'Naxçıvanbank', 'PAŞA Bank', 'Premium Bank', 'Rabitəbank', 'Turan Bank',
        'Unibank', 'VTB (Azərbaycan)', 'Xalq Bank', 'Yapı Kredi Bank Azərbaycan', 'Yelo Bank', 'Ziraat Bank Azərbaycan',
    ];
}
