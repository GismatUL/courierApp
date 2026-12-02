<?php

namespace App\Modules\Website\Enums;

/** Processing state of a business lead or courier application. */
enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Yeni',
            self::Contacted => 'Əlaqə saxlanıldı',
            self::Accepted => 'Qəbul edildi',
            self::Rejected => 'İmtina edildi',
        };
    }

    /** Badge classes for admin lists. */
    public function badge(): string
    {
        return match ($this) {
            self::New => 'bg-sky-50 text-sky-700',
            self::Contacted => 'bg-amber-50 text-amber-700',
            self::Accepted => 'bg-emerald-50 text-emerald-700',
            self::Rejected => 'bg-surface text-muted',
        };
    }
}
