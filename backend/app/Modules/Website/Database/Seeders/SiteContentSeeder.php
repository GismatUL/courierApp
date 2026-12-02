<?php

namespace App\Modules\Website\Database\Seeders;

use App\Modules\Website\Models\LegalPage;
use App\Modules\Website\Models\Solution;
use Illuminate\Database\Seeder;

/**
 * The industry solutions and legal pages the website shipped with (content/*.json, exported from its copy).
 * Also run by the migration that creates their tables, because deploys only migrate. Idempotent: existing
 * rows are left as edited in the admin.
 */
class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->solutions();
        $this->legalPages();
    }

    /** content/solutions.json: the industry pages the website shipped with (exported from its copy). */
    private function solutions(): void
    {
        foreach ($this->content('solutions') as $i => $s) {
            Solution::firstOrCreate(['slug' => $s['slug']], [
                'icon' => $s['icon'], 'title' => $s['title'], 'short' => $s['short'], 'lead' => $s['lead'],
                'points' => array_map(fn ($p) => ['title' => $p[0], 'text' => $p[1]], $s['points']),
                'vehicle' => $s['vehicle'], 'extras' => $s['extras'], 'for_business' => $s['business'], 'position' => $i + 1,
            ]);
        }
    }

    /** content/legal-pages.json: terms, privacy and consent with {company}-style placeholders. */
    private function legalPages(): void
    {
        foreach ($this->content('legal-pages') as $slug => $page) {
            LegalPage::firstOrCreate(['slug' => $slug], [
                'title' => $page['title'], 'lead' => $page['lead'], 'sections' => $page['sections'], 'revised_on' => '2026-12-02',
            ]);
        }
    }

    private function content(string $name): array
    {
        return json_decode(file_get_contents(__DIR__."/content/{$name}.json"), true, flags: JSON_THROW_ON_ERROR);
    }
}
