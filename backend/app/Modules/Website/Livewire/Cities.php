<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Livewire\Forms\CityForm;
use App\Modules\Website\Models\City;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\ManagesFormModal;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Şəhərlər of the website's city picker and courier sign-up (GET /api/v1/cities). */
#[Title('Şəhərlər')]
class Cities extends Component
{
    use ConfirmsDeletion, HasAbilities, ManagesFormModal, Toasts;

    public CityForm $form;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $region = '';

    public function resetFilters(): void
    {
        $this->reset('search', 'region');
    }

    protected function abilities(): array
    {
        return ['create' => 'website_content_create', 'update' => 'website_content_update', 'delete' => 'website_content_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return City::query();
    }

    public function render()
    {
        return view('website::cities', [
            'cities' => City::query()
                ->when($this->search !== '', fn ($q) => $q->whereLike('name', "%{$this->search}%"))
                ->when($this->region !== '', fn ($q) => $q->where('region', $this->region))
                ->ordered()
                ->get(),
            'regions' => City::query()->distinct()->orderBy('region')->pluck('region'),
        ]);
    }
}
