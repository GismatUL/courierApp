<?php

namespace App\Shared\Support;

/** Azerbaijani mobile numbers, stored as +994XXXXXXXXX. */
final class Phone
{
    public const PATTERN = '/^\+994\d{9}$/';

    /** "+994 50 123-45-67", "994501234567" and "050 123 45 67" all become "+994501234567"; anything else is returned trimmed. */
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        $digits = preg_replace('/\D+/', '', $value);

        return match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '994') => '+'.$digits,
            strlen($digits) === 10 && str_starts_with($digits, '0') => '+994'.substr($digits, 1),
            strlen($digits) === 9 => '+994'.$digits,
            default => $value,
        };
    }
}
