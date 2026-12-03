<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\LegalPage;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Edits one of the fixed legal pages; the pages themselves are seeded, not created here. */
class LegalPageForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $title = '';

    public string $lead = '';

    public string $revised_on = '';

    /** @var list<array{anchor: string, title: string, body: string}> */
    public array $sections = [];

    public function setRecord(?int $id): void
    {
        $this->reset();
        $page = LegalPage::findOrFail($id);
        $this->id = $page->id;
        $this->title = $page->title;
        $this->lead = $page->lead;
        $this->revised_on = $page->revised_on->toDateString();
        $this->sections = array_map(fn ($s) => ['anchor' => $s['anchor'], 'title' => $s['title'], 'body' => $s['body']], $page->sections ?? []);
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'lead' => ['required', 'string', 'max:300'],
            'revised_on' => ['required', 'date'],
            'sections' => ['required', 'array', 'min:1', 'max:30'],
            'sections.*.anchor' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'distinct'],
            'sections.*.title' => ['required', 'string', 'max:150'],
            'sections.*.body' => ['required', 'string', 'max:10000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'sections.*.anchor.regex' => 'Lövbər yalnız kiçik latın hərfləri, rəqəmlər və "-" ola bilər.',
            'sections.*.anchor.distinct' => 'Lövbərlər təkrarlanmamalıdır.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => 'Başlıq', 'lead' => 'Giriş', 'revised_on' => 'Yenilənmə tarixi', 'sections' => 'Bölmələr',
            'sections.*.anchor' => 'Lövbər', 'sections.*.title' => 'Bölmə başlığı', 'sections.*.body' => 'Bölmə mətni',
        ];
    }

    public function addSection(): void
    {
        $this->sections[] = ['anchor' => '', 'title' => '', 'body' => ''];
    }

    public function removeSection(int $index): void
    {
        unset($this->sections[$index]);
        $this->sections = array_values($this->sections);
    }

    public function save(): string
    {
        $data = $this->validate();
        $data['sections'] = array_map(fn ($s) => [
            'anchor' => $s['anchor'], 'title' => trim($s['title']), 'body' => trim(str_replace("\r\n", "\n", $s['body'])),
        ], $data['sections']);

        LegalPage::findOrFail($this->id)->update($data);

        return 'Səhifə yeniləndi.';
    }
}
