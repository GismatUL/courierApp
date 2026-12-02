<?php

namespace Tests\Feature\Payroll;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Services\AccountLedger;
use App\Modules\Parcels\Models\ParcelEvent;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Modules\Payroll\Livewire\SalaryGenerates;
use App\Modules\Payroll\Livewire\SalaryPayments;
use App\Modules\Payroll\Models\SalaryGenerate;
use App\Modules\Payroll\Models\SalaryPayment;
use App\Modules\Payroll\Services\SalaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Parcels\CreatesParcels;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
        $this->courier = $this->courier();
        $this->courier->forceFill(['salary' => 450, 'bonus_type' => 'per_parcel', 'delivery_charge' => 1.5])->save();
    }

    /** Delivers $count parcels with the courier and dates the delivery events into the given month. */
    private function deliveries(int $count, string $at): void
    {
        $workflow = app(ParcelWorkflow::class);
        $lastEventId = (int) ParcelEvent::max('id');

        for ($i = 0; $i < $count; $i++) {
            $parcel = $this->parcel();
            foreach ([['received_warehouse', ['hub_id' => $this->hub->id]], ['assign_delivery', ['delivery_man_id' => $this->courier->id]], ['out_for_delivery', []], ['delivered', ['cash_pay' => 25]]] as [$action, $input]) {
                $workflow->apply($parcel, $action, $input, $this->admin->id);
            }
        }

        ParcelEvent::where('action', 'delivered')->where('id', '>', $lastEventId)->update(['created_at' => $at]);
    }

    private function account(float $opening): Account
    {
        $account = Account::create(['type' => 'admin', 'gateway' => 'cash', 'holder_name' => 'Kassa']);
        app(AccountLedger::class)->open($account, $opening);

        return $account->refresh();
    }

    public function test_pages_need_their_permissions(): void
    {
        $this->get('/admin/salary-generates')->assertOk();
        $this->get('/admin/salary-payments')->assertOk();

        $this->actingAs(User::factory()->withPermissions(['salary_read'])->create());
        $this->get('/admin/salary-payments')->assertOk();
        $this->get('/admin/salary-generates')->assertForbidden();
        Livewire::test(SalaryPayments::class)->call('create')->assertForbidden();
    }

    public function test_auto_generation_adds_salary_and_bonus_once_per_month(): void
    {
        $staff = User::factory()->create(['salary' => 800]);
        User::factory()->create(['salary' => 0]);
        User::factory()->create(['salary' => 900, 'status' => false]);
        $this->deliveries(3, '2026-10-15 10:00:00');
        $this->deliveries(1, '2026-11-02 10:00:00'); // another month: no bonus for October

        Livewire::test(SalaryGenerates::class)->call('openAuto')->set('autoMonth', '2026-10')->call('autoGenerate')->assertHasNoErrors();

        $courierSalary = SalaryGenerate::where('user_id', $this->courier->user_id)->firstOrFail();
        $this->assertSame(['450.00', '4.50', '454.50', 'unpaid'], [$courierSalary->salary, $courierSalary->bonus, $courierSalary->amount, $courierSalary->status]);
        $this->assertSame('2026-10-01', $courierSalary->month->toDateString());
        $this->assertSame('800.00', SalaryGenerate::where('user_id', $staff->id)->value('amount'));
        $this->assertSame(2, SalaryGenerate::count());

        // Running it again adds nothing; a percent bonus uses the per-delivery fee as a percentage.
        Livewire::test(SalaryGenerates::class)->call('openAuto')->set('autoMonth', '2026-10')->call('autoGenerate');
        $this->assertSame(2, SalaryGenerate::count());

        $this->courier->forceFill(['bonus_type' => 'percent', 'delivery_charge' => 10])->save();
        $this->assertSame(1.5, app(SalaryService::class)->bonus($this->courier, Carbon::parse('2026-10-01', 'Asia/Baku')));
    }

    public function test_manual_salary_refuses_duplicates(): void
    {
        $staff = User::factory()->create();
        $page = fn () => Livewire::test(SalaryGenerates::class)->call('create')->set('formUserId', (string) $staff->id)->set('formMonth', '2026-10');

        $page()->set('formAmount', '500')->call('save')->assertHasNoErrors();
        $page()->set('formAmount', '600')->call('save')->assertHasErrors('formMonth');
        $this->assertSame('500.00', SalaryGenerate::firstOrFail()->amount);
    }

    public function test_payment_comes_out_of_the_account_and_marks_the_salary_paid(): void
    {
        $staff = User::factory()->create(['salary' => 800]);
        $generate = SalaryGenerate::create(['user_id' => $staff->id, 'month' => '2026-10-01', 'salary' => 800, 'amount' => 800]);
        $kassa = $this->account(1000);
        $page = fn () => Livewire::test(SalaryPayments::class)->call('create')
            ->set('formUserId', (string) $staff->id)->set('formMonth', '2026-10')->set('formAccountId', (string) $kassa->id);

        $page()->assertSet('formAmount', '800.00')->set('formAmount', '900')->call('save')->assertHasErrors('formAmount');
        $page()->set('formMonth', '2026-09')->set('formAmount', '100')->call('save')->assertHasErrors('formMonth');

        $page()->set('formAmount', '300')->call('save')->assertHasNoErrors();
        $this->assertSame('unpaid', $generate->refresh()->status);
        $this->assertSame('700.00', $kassa->refresh()->balance);

        // A salary with payments can't be edited or deleted.
        Livewire::test(SalaryGenerates::class)->call('confirmDelete', $generate->id)->call('delete');
        $this->assertModelExists($generate);

        $page()->assertSet('formAmount', '500.00')->call('save')->assertHasNoErrors();
        $this->assertSame('paid', $generate->refresh()->status);
        $this->assertSame('200.00', $kassa->refresh()->balance);
        $this->assertSame(2, BankTransaction::where('type', TransactionType::Expense)->count());

        // Deleting a payment refunds the account and reopens the salary.
        Livewire::test(SalaryPayments::class)->call('confirmDelete', SalaryPayment::latest('id')->value('id'))->call('delete');
        $this->assertSame('unpaid', $generate->refresh()->status);
        $this->assertSame('700.00', $kassa->refresh()->balance);
    }

    public function test_payment_may_not_exceed_the_account_balance(): void
    {
        $staff = User::factory()->create();
        SalaryGenerate::create(['user_id' => $staff->id, 'month' => '2026-10-01', 'salary' => 800, 'amount' => 800]);
        $kassa = $this->account(100);

        Livewire::test(SalaryPayments::class)->call('create')
            ->set('formUserId', (string) $staff->id)->set('formMonth', '2026-10')->set('formAccountId', (string) $kassa->id)
            ->call('save')->assertHasErrors('formAmount');

        $this->assertSame(0, SalaryPayment::count());
        $this->assertSame('100.00', $kassa->refresh()->balance);
    }
}
