<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Livewire\Forms\SolutionForm;
use App\Modules\Website\Models\Solution;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Industry pages of the website (/solutions, GET /api/v1/solutions). */
#[Title('Həllər')]
class Solutions extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts;

    public SolutionForm $form;

    protected function abilities(): array
    {
        return ['create' => 'website_content_create', 'update' => 'website_content_update', 'delete' => 'website_content_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return Solution::query();
    }

    public function render()
    {
        return view('website::solutions', ['solutions' => Solution::query()->ordered()->get(), 'icons' => Solution::ICONS]);
    }
}
