<?php

namespace App\Modules\Pricing\Services;

/** A stop of a quoted route; lat/lng are null when the address could not be located. */
final readonly class RoutePoint
{
    public function __construct(
        public string $address,
        public ?float $lat = null,
        public ?float $lng = null,
    ) {}

    public function located(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
