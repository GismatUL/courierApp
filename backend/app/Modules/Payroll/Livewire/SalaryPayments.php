<?php

namespace App\Modules\Payroll\Livewire;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\Account;
use App\Modules\Payroll\Models\SalaryGenerate;
use App\Modules\Payroll\Models\SalaryPayment;
use App\Modules\Payroll\Services\SalaryService;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Əməkhaqqı (spec §8.5 /admin/salarys): # · İstifadəçi · Hesabdan · Ay · Tarix · Qeyd · Məbləğ.
 * Paying takes the money off the chosen account; deleting a payment gives it back.
 */
#[Title('Əməkhaqqı')]
class SalaryPayments extends Component
{
    use HasAbilities, Toasts, WithPagination;

    #[Url(as: 'user', except: '')]
    public string $userId = '';

    #[Url(except: '')]
    public string $month = '';

    public bool $showForm = false;

    public string $formUserId = '';

    public string $formMonth = '';

    public string $formDate = '';

    public string $formAccountId = '';

    public string $formAmount = '';

    public string $formNote = '';

    public ?int $deletingId = null;

    protected function abilities(): array
    {
        return ['create' => 'salary_create', 'delete' => 'salary_delete'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['userId', 'month'], true)) {
            $this->resetPage();
        }

        // Pre-fill what is left to pay for the chosen salary.
        if (in_array($property, ['formUserId', 'formMonth'], true) && ($generate = $this->chosenGenerate())) {
            $this->formAmount = number_format((float) $generate->amount - (float) $generate->payments()->sum('amount'), 2, '.', '');
        }
    }

    private function chosenGenerate(): ?SalaryGenerate
    {
        return ctype_digit($this->formUserId) && preg_match('/^\d{4}-\d{2}$/', $this->formMonth)
            ? SalaryGenerate::where('user_id', (int) $this->formUserId)->where('month', $this->formMonth.'-01')->first()
            : null;
    }

    public function create(): void
    {
        $this->authorizeAction('create');
        $this->resetValidation();
        $this->reset('formUserId', 'formAccountId', 'formAmount', 'formNote');
        $this->formMonth = now('Asia/Baku')->subMonthNoOverflow()->format('Y-m');
        $this->formDate = now('Asia/Baku')->toDateString();
        $this->showForm = true;
    }

    public function save(SalaryService $salaries): void
    {
        $this->authorizeAction('create');
        $this->validate([
            'formUserId' => ['required', 'integer', 'exists:users,id'],
            'formMonth' => ['required', 'date_format:Y-m'],
            'formDate' => ['required', 'date_format:Y-m-d'],
            'formAccountId' => ['required', 'integer', Rule::exists('accounts', 'id')->where('status', true)],
            'formAmount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'formNote' => ['nullable', 'string', 'max:500'],
        ], ['formAccountId.exists' => 'Aktiv hesab seçin.'], [
            'formUserId' => 'İstifadəçi', 'formMonth' => 'Ay', 'formDate' => 'Tarix', 'formAccountId' => 'Hesabdan', 'formAmount' => 'Məbləğ', 'formNote' => 'Qeyd',
        ]);

        try {
            $salaries->pay((int) $this->formUserId, $this->formMonth, $this->formDate, Account::findOrFail((int) $this->formAccountId), $this->formAmount, $this->formNote, Auth::id());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError(['month' => 'formMonth', 'amount' => 'formAmount', 'account_id' => 'formAccountId'][$field] ?? 'formAmount', $messages[0]);
            }

            return;
        } catch (DomainException $e) {
            $this->addError('formAmount', $e->getMessage());

            return;
        }

        $this->showForm = false;
        $this->toast('Ödəniş qeyd edildi.');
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
        $payment = SalaryPayment::findOrFail($this->deletingId);
        $this->deletingId = null;
        $salaries->deletePayment($payment);
        $this->toast('Ödəniş silindi; məbləğ hesaba qaytarıldı.');
    }

    public function render()
    {
        $generate = $this->showForm ? $this->chosenGenerate() : null;

        return view('payroll::salary-payments', [
            'payments' => SalaryPayment::query()->with(['user:id,name', 'account'])
                ->when(ctype_digit($this->userId), fn ($q) => $q->where('user_id', (int) $this->userId))
                ->when(preg_match('/^\d{4}-\d{2}$/', $this->month), fn ($q) => $q->where('month', $this->month.'-01'))
                ->orderByDesc('date')->orderByDesc('id')
                ->paginate(20),
            'users' => User::query()->where('status', true)->orderBy('name')->get(['id', 'name']),
            'accounts' => $this->showForm ? Account::query()->where('status', true)->orderBy('holder_name')->get() : collect(),
            'generate' => $generate,
            'paid' => $generate ? (float) $generate->payments()->sum('amount') : 0.0,
        ]);
    }
}
