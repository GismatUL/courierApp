<?php

namespace App\Modules\Pricing\Livewire;

use App\Modules\Pricing\Livewire\Forms\PriceExtraForm;
use App\Modules\Pricing\Livewire\Forms\TariffForm;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Services\PricingRules;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Website prices: vehicle tariffs, paid extras and the order-wide rules (POST /api/v1/quote uses them). */
#[Title('Tariflər')]
class Tariffs extends Component
{
    use HasAbilities, Toasts;

    public TariffForm $tariff;

    public PriceExtraForm $extra;

    public bool $showTariff = false;

    public bool $showExtra = false;

    /** @var array<string, string> */
    public array $settings = [];

    public function mount(PricingRules $pricingRules): void
    {
        $this->settings = $pricingRules->all();
    }

    protected function abilities(): array
    {
        return ['update' => 'pricing_update'];
    }

    public function editTariff(int $id): void
    {
        $this->authorizeAction('update');
        $this->tariff->resetValidation();
        $this->tariff->setRecord($id);
        $this->showTariff = true;
    }

    public function editExtra(int $id): void
    {
        $this->authorizeAction('update');
        $this->extra->resetValidation();
        $this->extra->setRecord($id);
        $this->showExtra = true;
    }

    public function saveTariff(): void
    {
        $this->authorizeAction('update');
        $this->toast($this->tariff->save());
        $this->showTariff = false;
    }

    public function saveExtra(): void
    {
        $this->authorizeAction('update');
        $this->toast($this->extra->save());
        $this->showExtra = false;
    }

    public function saveRules(PricingRules $pricingRules): void
    {
        $this->authorizeAction('update');
        $values = $this->validate([
            'settings.pricing_scheduled_discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.pricing_insurance_included_value' => ['required', 'numeric', 'min:0', 'max:100000'],
            'settings.pricing_insurance_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.pricing_road_factor' => ['required', 'numeric', 'min:1', 'max:3'],
        ], attributes: array_combine(
            array_map(fn ($key) => "settings.{$key}", array_keys(PricingRules::RULES)),
            array_column(PricingRules::RULES, 0),
        ))['settings'];

        $pricingRules->save($values);
        $this->toast('Qaydalar yadda saxlanıldı.');
    }

    public function render()
    {
        return view('pricing::tariffs', [
            'tariffs' => VehicleTariff::query()->orderBy('position')->orderBy('id')->get(),
            'extras' => PriceExtra::query()->orderBy('id')->get(),
            'ruleLabels' => array_map(fn ($rule) => $rule[0], PricingRules::RULES),
        ]);
    }
}
