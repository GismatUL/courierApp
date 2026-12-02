<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Livewire\Forms\FaqForm;
use App\Modules\Website\Models\Faq;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Homepage FAQ (GET /api/v1/faq). */
#[Title('FAQ')]
class Faqs extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts;

    public FaqForm $form;

    protected function abilities(): array
    {
        return ['create' => 'website_content_create', 'update' => 'website_content_update', 'delete' => 'website_content_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return Faq::query();
    }

    public function render()
    {
        return view('website::faqs', ['faqs' => Faq::query()->ordered()->get()]);
    }
}
