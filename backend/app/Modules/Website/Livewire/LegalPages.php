<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Livewire\Forms\LegalPageForm;
use App\Modules\Website\Models\LegalPage;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Terms, privacy policy and consent (/terms, /privacy, /consent; GET /api/v1/legal/{slug}). Edit only. */
#[Title('Hüquqi səhifələr')]
class LegalPages extends Component
{
    use HasAbilities, ManagesFormModal, Toasts;

    public LegalPageForm $form;

    protected function abilities(): array
    {
        return ['update' => 'website_content_update'];
    }

    public function addSection(): void
    {
        $this->authorizeAction('update');
        $this->form->addSection();
    }

    public function removeSection(int $index): void
    {
        $this->authorizeAction('update');
        $this->form->removeSection($index);
    }

    public function render()
    {
        return view('website::legal-pages', ['pages' => LegalPage::query()->orderBy('id')->get()]);
    }
}
