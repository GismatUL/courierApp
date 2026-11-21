<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\Faq;
use Livewire\Attributes\Locked;
use Livewire\Form;

class FaqForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $question = '';

    public string $question_short = '';

    public string $answer = '';

    public string $answer_short = '';

    public int $position = 0;

    public bool $status = true;

    public function setRecord(?int $id): void
    {
        $this->reset();

        if ($id === null) {
            $this->position = (int) Faq::max('position') + 1;

            return;
        }

        $faq = Faq::findOrFail($id);
        $this->fill($faq->only(['id', 'question', 'answer', 'position', 'status']));
        $this->question_short = (string) $faq->question_short;
        $this->answer_short = (string) $faq->answer_short;
    }

    protected function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'question_short' => ['nullable', 'string', 'max:120'],
            'answer' => ['required', 'string', 'max:2000'],
            'answer_short' => ['nullable', 'string', 'max:1000'],
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['question' => 'Sual', 'question_short' => 'Qısa sual', 'answer' => 'Cavab', 'answer_short' => 'Qısa cavab', 'position' => 'Sıra'];
    }

    public function save(): string
    {
        $data = $this->validate();
        $data['question_short'] = $data['question_short'] ?: null;
        $data['answer_short'] = $data['answer_short'] ?: null;

        if ($this->id) {
            Faq::findOrFail($this->id)->update($data);

            return 'Sual yeniləndi.';
        }

        Faq::create($data);

        return 'Sual əlavə edildi.';
    }
}
