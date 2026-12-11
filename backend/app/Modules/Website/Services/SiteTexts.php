<?php

namespace App\Modules\Website\Services;

use App\Modules\Website\Models\SiteText;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Texts of the website's marketing pages (home, business, courier, pricing, contacts, legal entities, integrations).
 * Keys, labels, types and defaults are in Content/site-texts.php; saved values are site_texts rows. A key without a row
 * uses its default, so a text added to the catalog later shows up without a migration.
 */
class SiteTexts
{
    private const CACHE_KEY = 'site_texts.values';

    public const TYPES = ['line', 'text', 'list'];

    public const MAX = ['line' => 300, 'text' => 2000, 'list' => 6000];

    /** @var array<string, array{label: string, fields: array<string, array{0: string, 1: string, 2: string, 3?: string}>}>|null */
    private static ?array $catalog = null;

    /** @return array<string, array{label: string, fields: array<string, array{0: string, 1: string, 2: string, 3?: string}>}> */
    public function catalog(): array
    {
        return self::$catalog ??= require app_path('Modules/Website/Content/site-texts.php');
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3?: string}> every field by key */
    public function fields(): array
    {
        return array_merge(...array_values(array_map(fn ($g) => $g['fields'], $this->catalog())));
    }

    /** @return array<string, string> raw values (defaults for keys never saved) */
    public function values(): array
    {
        $saved = Cache::rememberForever(self::CACHE_KEY, fn () => SiteText::query()->pluck('value', 'key')->all());

        $values = [];
        foreach ($this->fields() as $key => [, , $default]) {
            $values[$key] = array_key_exists($key, $saved) ? (string) $saved[$key] : $default;
        }

        return $values;
    }

    /** @param array<string, ?string> $values only catalog keys are stored */
    public function save(array $values): void
    {
        $fields = $this->fields();

        DB::transaction(function () use ($values, $fields) {
            foreach (array_intersect_key($values, $fields) as $key => $value) {
                SiteText::updateOrCreate(['key' => $key], ['value' => $this->normalize((string) $value)]);
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    /** Writes the default of every key that has no row yet; existing (edited) rows are left alone. */
    public function seedDefaults(): void
    {
        $existing = SiteText::query()->pluck('key')->all();
        $now = now();
        $rows = [];

        foreach ($this->fields() as $key => [, , $default]) {
            if (! in_array($key, $existing, true)) {
                $rows[] = ['key' => $key, 'value' => $default, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        if ($rows) {
            SiteText::insert($rows);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The public shape (GET /api/v1/texts): line and text fields as strings, list fields as rows of trimmed cells.
     * An empty value stays empty, so the website hides that text.
     *
     * @return array<string, string|list<list<string>>>
     */
    public function toArray(): array
    {
        $fields = $this->fields();
        $out = [];

        foreach ($this->values() as $key => $value) {
            $out[$key] = $fields[$key][1] === 'list' ? self::rows($value) : $value;
        }

        return $out;
    }

    /** @return list<list<string>> "a | b\nc | d" → [["a", "b"], ["c", "d"]]; blank lines are skipped. */
    public static function rows(string $value): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', $value) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map('trim', explode('|', $line));
        }

        return $rows;
    }

    /** Unifies line breaks and trims trailing spaces of each line (leading spaces are part of some designs). */
    private function normalize(string $value): string
    {
        $lines = preg_split('/\R/u', str_replace("\r\n", "\n", $value));

        return trim(implode("\n", array_map('rtrim', $lines)), "\n");
    }
}
