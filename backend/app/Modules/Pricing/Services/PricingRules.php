<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Settings\Services\Settings;

/** Order-wide pricing values, kept as settings rows (through the Settings module's service). */
class PricingRules
{
    /** key => [label, default] */
    public const RULES = [
        'pricing_scheduled_discount_pct' => ['Planlı çatdırılma endirimi, %', '15'],
        'pricing_insurance_included_value' => ['Sığortaya daxil olan dəyər, ₼', '100'],
        'pricing_insurance_rate_pct' => ['Əlavə sığorta, dəyərin %-i', '0.5'],
        'pricing_road_factor' => ['Yol əmsalı (düz xətt məsafəsi × əmsal)', '1.3'],
    ];

    public function __construct(private readonly Settings $settings) {}

    public function scheduledDiscountPercent(): float
    {
        return $this->value('pricing_scheduled_discount_pct');
    }

    public function insuranceIncludedValue(): float
    {
        return $this->value('pricing_insurance_included_value');
    }

    public function insuranceRatePercent(): float
    {
        return $this->value('pricing_insurance_rate_pct');
    }

    /** Roads are longer than the straight line between two points: distance = straight line × this. */
    public function roadFactor(): float
    {
        return $this->value('pricing_road_factor');
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return array_map(fn (string $key) => (string) $this->value($key), array_combine(array_keys(self::RULES), array_keys(self::RULES)));
    }

    /** @param array<string, float|string> $values */
    public function save(array $values): void
    {
        $this->settings->set(array_intersect_key($values, self::RULES));
    }

    private function value(string $key): float
    {
        return (float) $this->settings->get($key, self::RULES[$key][1]);
    }
}
