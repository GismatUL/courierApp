<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Services\SiteTexts;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Texts of the website's marketing pages, one tab per page (GET /api/v1/texts). */
#[Title('Səhifə mətnləri')]
class SiteTextsPage extends Component
{
    use HasAbilities, Toasts;

    #[Url(as: 'page')]
    public string $group = 'home';

    /** @var array<string, string> */
    public array $values = [];

    protected function abilities(): array
    {
        return ['update' => 'website_content_update'];
    }

    public function mount(SiteTexts $texts): void
    {
        $this->values = $texts->values();

        if (! array_key_exists($this->group, $texts->catalog())) {
            $this->group = array_key_first($texts->catalog());
        }
    }

    public function show(string $group, SiteTexts $texts): void
    {
        if (array_key_exists($group, $texts->catalog())) {
            $this->group = $group;
            $this->resetValidation();
        }
    }

    /** Puts the original copy of one field back into the form (saved with the rest). */
    public function restore(string $key, SiteTexts $texts): void
    {
        $field = $texts->fields()[$key] ?? null;

        if ($field !== null) {
            $this->values[$key] = $field[2];
        }
    }

    public function save(SiteTexts $texts): void
    {
        $this->authorizeAction('update');
        $fields = $texts->catalog()[$this->group]['fields'];

        $rules = [];
        $attributes = [];
        foreach ($fields as $key => [$label, $type]) {
            $rules["values.$key"] = ['nullable', 'string', 'max:'.SiteTexts::MAX[$type]];
            $attributes["values.$key"] = $label;
        }

        $data = $this->validate($rules, [], $attributes)['values'] ?? [];
        $texts->save(array_map(fn ($v) => (string) $v, array_intersect_key($data, $fields)));
        $this->values = $texts->values();
        $this->toast('Yadda saxlanıldı. Saytda 5 dəqiqə ərzində yenilənir.');
    }

    public function render(SiteTexts $texts)
    {
        $catalog = $texts->catalog();

        return view('website::site-texts', [
            'groups' => array_map(fn ($g) => $g['label'], $catalog),
            'fields' => $catalog[$this->group]['fields'],
            'defaults' => array_map(fn ($f) => $f[2], $catalog[$this->group]['fields']),
        ]);
    }
}
