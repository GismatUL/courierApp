<?php

namespace App\Modules\Finance\Enums;

/** Spec §6.5 status of a merchant invoice. */
enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';

    public function label(): string
    {
        return $this === self::Paid ? 'Ödənilmiş' : 'Ödənilməmiş';
    }
}
