<?php

namespace App\Modules\Website\Support;

/**
 * ASCII URL slug for an Azerbaijani name: "Şəki" → "seki", "Güllər və hədiyyələr" → "guller-ve-hediyyeler".
 * Must produce the same result as slugify() in frontend/lib/slug.ts, which builds the same links.
 */
final class AzSlug
{
    private const MAP = [
        'ə' => 'e', 'ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'İ' => 'i',
        'Ə' => 'e', 'Ç' => 'c', 'Ğ' => 'g', 'Ö' => 'o', 'Ş' => 's', 'Ü' => 'u', 'I' => 'i',
    ];

    public static function make(string $name): string
    {
        $ascii = mb_strtolower(strtr($name, self::MAP));
        $ascii = preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($ascii, \Normalizer::FORM_KD));

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
    }
}
