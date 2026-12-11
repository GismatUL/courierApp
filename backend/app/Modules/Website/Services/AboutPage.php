<?php

namespace App\Modules\Website\Services;

use App\Modules\Settings\Services\Settings;
use App\Modules\Website\Models\AboutBlock;

/** Heading of the "Haqqımızda" page (settings rows) and its blocks, as the website reads them (GET /api/v1/about). */
class AboutPage
{
    public const DEFAULTS = [
        'about_title' => 'Haqqımızda',
        'about_lead' => 'Kuryer.net — Azərbaycan boyu, qapıdan qapıya çatdırılma.',
    ];

    public function __construct(private readonly Settings $settings) {}

    /** @return array{about_title: string, about_lead: string} */
    public function heading(): array
    {
        return array_map(fn ($key) => (string) ($this->settings->get($key) ?? self::DEFAULTS[$key]), array_combine(array_keys(self::DEFAULTS), array_keys(self::DEFAULTS)));
    }

    public function saveHeading(string $title, string $lead): void
    {
        $this->settings->set(['about_title' => $title, 'about_lead' => $lead]);
    }

    public function toArray(): array
    {
        $heading = $this->heading();

        return [
            'title' => $heading['about_title'],
            'lead' => $heading['about_lead'],
            'blocks' => AboutBlock::active()->ordered()->get()->map(fn (AboutBlock $b) => [
                'id' => $b->id,
                'type' => $b->type,
                'title' => $b->title,
                'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $b->body)))),
                'image_url' => $b->imageUrl(),
                'youtube_id' => $b->youtube_id,
                'layout' => $b->layout,
            ])->all(),
        ];
    }
}
