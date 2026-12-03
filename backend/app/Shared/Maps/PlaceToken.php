<?php

namespace App\Shared\Maps;

/**
 * Signed coordinates of a suggestion. The website sends the token back with the stop, so the server knows where
 * the address is without trusting coordinates from the browser (they set the price). The signature covers the
 * label, so a token only counts for the exact address text it was issued with.
 */
class PlaceToken
{
    public static function issue(Place $place): string
    {
        $payload = sprintf('%.6f,%.6f', $place->lat, $place->lng);

        return $payload.'.'.self::sign($payload, $place->label());
    }

    /** @return array{lat: float, lng: float}|null */
    public static function read(?string $token, string $address): ?array
    {
        if ($token === null || ! preg_match('/^(-?\d{1,3}\.\d{6}),(-?\d{1,3}\.\d{6})\.([0-9a-f]{64})$/', $token, $m)) {
            return null;
        }

        if (! hash_equals(self::sign("{$m[1]},{$m[2]}", $address), $m[3])) {
            return null;
        }

        return ['lat' => (float) $m[1], 'lng' => (float) $m[2]];
    }

    private static function sign(string $payload, string $label): string
    {
        return hash_hmac('sha256', 'place|'.$payload.'|'.trim($label), (string) config('app.key'));
    }
}
