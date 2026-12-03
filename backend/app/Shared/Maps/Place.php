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
    ) {}

    public function label(): string
    {
        return $this->subtitle === null ? $this->title : "{$this->title}, {$this->subtitle}";
    }
}
