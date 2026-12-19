<?php

namespace App\Shared\Maps;

/** A real address found by the AddressSearch: `label` is what the website shows and sends back as the stop's address. */
final readonly class Place
{
    public function __construct(
        public string $title,
        public ?string $subtitle,
        public float $lat,
        public float $lng,
        /** The house number was typed but is not on the map: the point is somewhere on the street. */
        public bool $approximate = false,
    ) {}

    public function label(): string
    {
        return $this->subtitle === null ? $this->title : "{$this->title}, {$this->subtitle}";
    }
}
