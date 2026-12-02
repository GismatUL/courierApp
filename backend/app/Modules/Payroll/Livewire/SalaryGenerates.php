<?php

namespace App\Modules\Payroll\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Payroll\Models\SalaryGenerate;
use App\Modules\Payroll\Services\SalaryService;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Əmək haqqı yaradın (spec §8.5): # · İstifadəçi · Ay · Məbləğ ("Maaş: 450.00, Bonus: 0.83") · Status · Qeyd.
 * "Avtomatik" generates the month for everyone; "Əl ilə" adds or edits one unpaid salary.
 */
#[Title('Əmək haqqı yaradın')]
class SalaryGenerates extends Component
{
    use HasAbilities, Toasts, WithPagination;

    #[Url(as: 'user', except: '')]
    public string $userId = '';

    #[Url(except: '')]
    public string $month = '';

    public bool $showAuto = false;

    public string $autoMonth = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public string $formUserId = '';

    public string $formMonth = '';

    public string $formAmount = '';

    public string $formNote = '';

    public ?int $deletingId = null;

    protected function abilities(): array
    {
        return ['create' => 'salary_generate_create', 'update' => 'salary_generate_update', 'delete' => 'salary_generate_delete'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['userId', 'month'], true)) {
            $this->resetPage();
        }
    }

    public function openAuto(): void
    {
        $this->authorizeAction('create');
        $this->resetValidation();
        $this->autoMonth = now('Asia/Baku')->subMonthNoOverflow()->format('Y-m');
        $this->showAuto = true;
    }

    public function autoGenerate(SalaryService $salaries): void
    {
        $this->authorizeAction('create');
        $this->validate(['autoMonth' => ['required', 'date_format:Y-m']], [], ['autoMonth' => 'Ay']);
        $count = $salaries->autoGenerate($this->autoMonth, Auth::id());
        $this->showAuto = false;
        $this->toast($count ? "{$count} maaş yaradıldı." : 'Yeni maaş yaradılmadı: hamısı artıq var və ya maaş təyin edilməyib.', $count ? 'success' : 'error');
    }

    public function create(): void
    {
        $this->authorizeAction('create');
        $this->openForm(null);
    }

    public function edit(int $id): void
    {
        $this->authorizeAction('update');
        $this->openForm(SalaryGenerate::findOrFail($id));
    }

    private function openForm(?SalaryGenerate $generate): void
    {
        $this->resetValidation();
        $this->editingId = $generate?->id;
        $this->formUserId = (string) $generate?->user_id;
        $this->formMonth = $generate?->month->format('Y-m') ?? now('Asia/Baku')->format('Y-m');
        $this->formAmount = (string) $generate?->amount;
        $this->formNote = (string) $generate?->note;
        $this->showForm = true;
    }

    public function save(SalaryService $salaries): void
    {
        $this->authorizeAction($this->editingId ? 'update' : 'create');
        $this->validate([
            'formUserId' => ['required', 'integer', 'exists:users,id'],
            'formMonth' => ['required', 'date_format:Y-m'],
            'formAmount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'formNote' => ['nullable', 'string', 'max:500'],
        ], [], ['formUserId' => 'İstifadəçi', 'formMonth' => 'Ay', 'formAmount' => 'Məbləğ', 'formNote' => 'Qeyd']);

        try {
            $salaries->saveManual(
                $this->editingId ? SalaryGenerate::findOrFail($this->editingId) : null,
                (int) $this->formUserId, $this->formMonth, $this->formAmount, $this->formNote, Auth::id(),
            );
        } catch (ValidationException $e) {
            $this->addError('formMonth', collect($e->errors())->flatten()->first());

            return;
        }

        $this->showForm = false;
        $this->toast($this->editingId ? 'Maaş yeniləndi.' : 'Maaş əlavə edildi.');
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizeAction('delete');
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(SalaryService $salaries): void
    {
        $this->authorizeAction('delete');
        $generate = SalaryGenerate::findOrFail($this->deletingId);
        $this->deletingId = null;

        try {
            $salaries->deleteGenerate($generate);
        } catch (ValidationException $e) {
            $this->toast(collect($e->errors())->flatten()->first(), 'error');

            return;
        }

        $this->toast('Silindi.');
    }

    public function render()
    {
        return view('payroll::salary-generates', [
            'generates' => SalaryGenerate::query()->with('user:id,name')->withSum('payments', 'amount')
                ->when(ctype_digit($this->userId), fn ($q) => $q->where('user_id', (int) $this->userId))
                ->when(preg_match('/^\d{4}-\d{2}$/', $this->month), fn ($q) => $q->where('month', $this->month.'-01'))
                ->orderByDesc('month')->orderBy('user_id')
                ->paginate(20),
            'users' => User::query()->where('status', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
