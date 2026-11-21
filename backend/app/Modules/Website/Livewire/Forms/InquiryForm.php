<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

/** Staff processing of a website request: status and an internal note. The visitor's own data stays as sent. */
abstract class InquiryForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $status = 'new';

    public string $note = '';

    abstract protected function query(): Builder;

    public function setRecord(?int $id): void
    {
        $this->reset();
        $record = $this->query()->findOrFail($id);
        $this->id = $record->id;
        $this->status = $record->status->value;
        $this->note = (string) $record->note;
    }

    protected function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['status' => 'Status', 'note' => 'Qeyd'];
    }

    public function save(): string
    {
        $data = $this->validate();
        $record = $this->query()->findOrFail($this->id);
        $record->fill(['status' => $data['status'], 'note' => $data['note'] ?: null]);

        if ($record->isDirty('status')) {
            $record->handled_by = auth()->id();
        }

        $record->save();

        return 'Müraciət yeniləndi.';
    }
}
