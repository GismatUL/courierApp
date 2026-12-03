<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\Solution;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Points are edited one per line as "Title | text", extras one per line. */
class SolutionForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $slug = '';

    public string $icon = 'box';

    public string $title = '';

    public string $short = '';

    public string $lead = '';

    public string $points = '';

    public string $vehicle = '';

    public string $extras = '';

    public bool $for_business = true;

    public int $position = 0;

    public bool $status = true;

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            $this->position = (int) Solution::max('position') + 1;

            return;
        }

        $s = Solution::findOrFail($id);
        $this->fill($s->only(['id', 'slug', 'icon', 'title', 'short', 'lead', 'vehicle', 'for_business', 'position', 'status']));
        $this->points = implode("\n", array_map(fn ($p) => "{$p['title']} | {$p['text']}", $s->points ?? []));
        $this->extras = implode("\n", $s->extras ?? []);
    }

    protected function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('solutions', 'slug')->ignore($this->id)],
            'icon' => ['required', Rule::in(Solution::ICONS)],
            'title' => ['required', 'string', 'max:120'],
            'short' => ['required', 'string', 'max:120'],
            'lead' => ['required', 'string', 'max:1000'],
            'points' => ['required', 'string', 'max:4000'],
            'vehicle' => ['required', 'string', 'max:120'],
            'extras' => ['nullable', 'string', 'max:1000'],
            'for_business' => ['boolean'],
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return ['slug.regex' => 'Yalnız kiçik latın hərfləri, rəqəmlər və "-" (məs. onlayn-magazalar).'];
    }

    protected function validationAttributes(): array
    {
        return [
            'slug' => 'URL', 'icon' => 'İkon', 'title' => 'Başlıq', 'short' => 'Qısa təsvir', 'lead' => 'Giriş mətni',
            'points' => 'Üstünlüklər', 'vehicle' => 'Nəqliyyat', 'extras' => 'Əlavə xidmətlər', 'position' => 'Sıra',
        ];
    }

    /** @return list<array{title: string, text: string}> */
    private function parsedPoints(): array
    {
        $points = [];
        foreach (preg_split('/\R/u', $this->points) as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$title, $text] = array_map('trim', explode('|', $line, 2)) + [1 => ''];
            $points[] = ['title' => $title, 'text' => $text];
        }

        return $points;
    }

    public function save(): string
    {
        $data = $this->validate();
        $data['points'] = $this->parsedPoints();
        if ($data['points'] === [] || array_filter($data['points'], fn ($p) => $p['title'] === '' || $p['text'] === '')) {
            throw ValidationException::withMessages(['form.points' => 'Hər sətir «Başlıq | mətn» şəklində olmalıdır.']);
        }
        $data['extras'] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $data['extras']))));

        if ($this->id) {
            Solution::findOrFail($this->id)->update($data);

            return 'Həll yeniləndi.';
        }

        Solution::create($data);

        return 'Həll əlavə edildi.';
    }
}
