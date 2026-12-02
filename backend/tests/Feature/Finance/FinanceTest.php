<?php

namespace Tests\Feature\Finance;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Livewire\Accounts;
use App\Modules\Finance\Livewire\BankTransactions;
use App\Modules\Finance\Livewire\Expenses;
use App\Modules\Finance\Livewire\Incomes;
use App\Modules\Finance\Livewire\MerchantInvoiceTab;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\AccountHead;
use App\Modules\Finance\Models\BankTransaction;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Income;
use App\Modules\Finance\Models\MerchantInvoice;
use App\Modules\Finance\Services\AccountLedger;
use App\Modules\Finance\Services\MerchantInvoices;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Parcels\CreatesParcels;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use CreatesParcels, RefreshDatabase;

    private ParcelWorkflow $workflow;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpParcels();
        $this->workflow = app(ParcelWorkflow::class);
        $this->courier = $this->courier();
    }

    private function account(float $opening = 0, string $name = 'Kassa'): Account
    {
        $account = Account::create(['type' => 'admin', 'gateway' => 'cash', 'holder_name' => $name]);
        app(AccountLedger::class)->open($account, $opening);

        return $account->refresh();
    }

    /** A parcel delivered with the given payment split; total to collect is 25.00 (COD 20 + fee 5). */
    private function delivered(array $payment = ['cash_pay' => 25]): Parcel
    {
        $parcel = $this->parcel();
        foreach ([['received_warehouse', ['hub_id' => $this->hub->id]], ['assign_delivery', ['delivery_man_id' => $this->courier->id]], ['out_for_delivery', []], ['delivered', $payment]] as [$action, $input]) {
            $this->workflow->apply($parcel, $action, $input, $this->admin->id);
        }

        return $parcel->refresh();
    }

    private function accountHead(string $name): AccountHead
    {
        return AccountHead::where('name', $name)->firstOrFail();
    }

    public function test_pages_need_their_permissions(): void
    {
        foreach (['/admin/accounts', '/admin/incomes', '/admin/expenses', '/admin/bank-transactions', '/admin/bank-transactions/export'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->withPermissions(['income_read'])->create());
        $this->get('/admin/incomes')->assertOk()->assertDontSee('Əlavə et');
        foreach (['/admin/accounts', '/admin/expenses', '/admin/bank-transactions', '/admin/bank-transactions/export'] as $url) {
            $this->get($url)->assertForbidden();
        }
        Livewire::test(Incomes::class)->call('create')->assertForbidden();
    }

    public function test_account_opening_balance_is_set_once(): void
    {
        Livewire::test(Accounts::class)->call('create')
            ->set('form.gateway', 'bank')->set('form.holder_name', 'Şirkət')->set('form.opening_balance', '100')
            ->call('save')->assertHasErrors(['form.account_no', 'form.bank'])
            ->set('form.account_no', 'AZ21NABZ00000000137010001944')->set('form.bank', 'Kapital Bank')
            ->call('save')->assertHasNoErrors();

        $account = Account::firstOrFail();
        $this->assertSame('100.00', $account->balance);

        Livewire::test(Accounts::class)->call('edit', $account->id)->set('form.opening_balance', '999')->set('form.holder_name', 'Şirkət MMC')->call('save');
        $this->assertSame('100.00', $account->refresh()->balance);
        $this->assertSame('Şirkət MMC', $account->holder_name);

        Livewire::test(Accounts::class)->call('create')->set('form.gateway', 'bkash')->call('save')->assertHasErrors('form.gateway');
    }

    public function test_delivery_journals_the_fee_and_undo_removes_it(): void
    {
        $parcel = $this->delivered();

        $row = BankTransaction::firstOrFail();
        $this->assertSame(TransactionType::Income, $row->type);
        $this->assertNull($row->account_id);
        $this->assertSame('5.00', $row->amount);
        $this->assertSame($this->courier->id, $row->delivery_man_id);
        $this->assertSame($this->merchant->id, $row->merchant_id);
        $this->assertStringContainsString('Çatdırılma haqqı', $row->note);

        $this->workflow->undo($parcel, $this->admin->id);
        $this->assertSame(0, BankTransaction::count());
    }

    public function test_cash_received_from_courier_moves_money_to_the_account(): void
    {
        $this->delivered(['cash_pay' => 15, 'pos_pay' => 10]);
        $kassa = $this->account();
        $parcel = Parcel::firstOrFail();

        $form = fn () => Livewire::test(Incomes::class)->call('create')
            ->set('form.account_head_id', (string) $this->accountHead('Kuryerdən alındı')->id)
            ->set('form.delivery_man_id', (string) $this->courier->id)
            ->set('form.account_id', (string) $kassa->id);

        $form()->set('form.pay_type', 'cash')->set('form.amount', '16')->call('save')->assertHasErrors('form.amount');
        $this->assertSame('15.00', $this->courier->refresh()->balance_cash);

        $form()->set('form.pay_type', '')->set('form.amount', '5')->call('save')->assertHasErrors('form.pay_type');
        $form()->set('form.pay_type', 'cash')->set('form.amount', '12')->set('form.tracking_id', 'NOPE')->call('save')->assertHasErrors('form.tracking_id');

        $form()->set('form.pay_type', 'cash')->set('form.amount', '12')->set('form.tracking_id', $parcel->tracking_id)
            ->set('receipt', UploadedFile::fake()->create('qaime.pdf', 20, 'application/pdf'))
            ->call('save')->assertHasNoErrors();

        $income = Income::firstOrFail();
        $this->assertSame('3.00', $this->courier->refresh()->balance_cash);
        $this->assertSame('10.00', $this->courier->balance_pos);
        $this->assertSame('12.00', $kassa->refresh()->balance);
        $this->assertSame($parcel->id, $income->parcel_id);
        Storage::disk('local')->assertExists($income->receipt);
        $this->get(route('admin.incomes.receipt', $income))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(2, BankTransaction::count());

        // Delete reverses both balances.
        Livewire::test(Incomes::class)->call('confirmDelete', $income->id)->call('delete');
        $this->assertSame('15.00', $this->courier->refresh()->balance_cash);
        $this->assertSame('0.00', $kassa->refresh()->balance);
        $this->assertSame(1, BankTransaction::count());
        Storage::disk('local')->assertMissing($income->receipt);
    }

    public function test_cash_received_needs_its_own_permission(): void
    {
        $this->delivered();
        $kassa = $this->account();
        $this->actingAs(User::factory()->withPermissions(['income_read', 'income_create'])->create());

        Livewire::test(Incomes::class)->call('create')
            ->set('form.account_head_id', (string) $this->accountHead('Kuryerdən alındı')->id)
            ->set('form.delivery_man_id', (string) $this->courier->id)->set('form.pay_type', 'cash')
            ->set('form.account_id', (string) $kassa->id)->set('form.amount', '5')
            ->call('save')->assertForbidden();

        // A plain income works with income_create alone, and a hidden courier field is ignored.
        Livewire::test(Incomes::class)->call('create')
            ->set('form.account_head_id', (string) $this->accountHead('Digər gəlir')->id)
            ->set('form.delivery_man_id', (string) $this->courier->id)->set('form.pay_type', 'cash')
            ->set('form.account_id', (string) $kassa->id)->set('form.amount', '5')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('25.00', $this->courier->refresh()->balance_cash);
        $this->assertNull(Income::firstOrFail()->delivery_man_id);
    }

    public function test_expense_may_not_exceed_the_account_balance(): void
    {
        $kassa = $this->account(50);
        $passive = $this->account(500, 'Köhnə');
        $passive->update(['status' => false]);

        $form = fn () => Livewire::test(Expenses::class)->call('create')
            ->set('form.account_head_id', (string) $this->accountHead('Hesabdan çıxarış')->id)->set('form.title', 'Yanacaq');

        $form()->set('form.account_id', (string) $kassa->id)->set('form.amount', '60')->call('save')->assertHasErrors('form.amount');
        $form()->set('form.account_id', (string) $passive->id)->set('form.amount', '10')->call('save')->assertHasErrors('form.account_id');
        $form()->set('form.account_id', (string) $kassa->id)->set('form.amount', '20')->call('save')->assertHasNoErrors();

        $this->assertSame('30.00', $kassa->refresh()->balance);
        $this->assertSame(TransactionType::Expense, BankTransaction::firstOrFail()->type);

        // Editing changes the details only, never the money.
        $expense = Expense::firstOrFail();
        Livewire::test(Expenses::class)->call('edit', $expense->id)->set('form.amount', '1')->set('form.note', 'Avtomobil')->set('form.date', '2026-11-01')->call('save')->assertHasNoErrors();
        $this->assertSame('20.00', $expense->refresh()->amount);
        $this->assertSame('Avtomobil', $expense->note);
        $this->assertSame('2026-11-01', BankTransaction::firstOrFail()->date->toDateString());

        Livewire::test(Accounts::class)->call('confirmDelete', $kassa->id)->call('delete');
        $this->assertModelExists($kassa);
    }

    public function test_bank_transactions_filter_and_export(): void
    {
        $this->delivered();
        $kassa = $this->account(100);
        app(AccountLedger::class)->post(TransactionType::Expense, $kassa, 40, $kassa, ['date' => '2026-01-05', 'note' => 'Köhnə xərc']);

        Livewire::test(BankTransactions::class)->assertSee('Çatdırılma haqqı')->assertSee('Köhnə xərc')
            ->set('type', 'expense')->assertDontSee('Çatdırılma haqqı')->assertSee('Köhnə xərc')
            ->set('type', '')->set('from', '2026-02-01')->assertDontSee('Köhnə xərc');

        $response = $this->get('/admin/bank-transactions/export?type=income');
        $response->assertOk();
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_merchant_invoice_generation_payment_and_guards(): void
    {
        $delivered = $this->delivered(['cash_pay' => 20, 'card_pay' => 5]);
        $this->merchant->update(['return_charge_pct' => 50]);
        $returned = $this->parcel();
        foreach ([['received_warehouse', ['hub_id' => $this->hub->id]], ['returned_to_merchant', []]] as [$action, $input]) {
            $this->workflow->apply($returned, $action, $input, $this->admin->id);
        }
        $this->parcel(); // still pending: not invoiced
        $kassa = $this->account(10);

        $this->get("/admin/merchants/{$this->merchant->id}?tab=invoices")->assertOk()->assertSee('Faktura yarat');

        $tab = Livewire::test(MerchantInvoiceTab::class, ['merchantId' => $this->merchant->id])
            ->call('openGenerate')->assertSet('generating', true)->call('generate')->assertHasNoErrors();

        $invoice = MerchantInvoice::firstOrFail();
        $this->assertSame(['7.50', '25.00', '17.50'], [$invoice->total, $invoice->cash_collection, $invoice->payable]); // 5 + 2.5 return fee
        $this->assertEqualsCanonicalizing([$delivered->id, $returned->id], $invoice->parcels()->pluck('parcels.id')->all());

        // Nothing left to invoice; an invoiced delivery can't be undone.
        $tab->call('openGenerate')->call('generate')->assertHasErrors('until');
        try {
            $this->workflow->undo($delivered, $this->admin->id);
            $this->fail('Undo of an invoiced delivery must be refused.');
        } catch (ValidationException) {
            $this->assertSame(9, $delivered->refresh()->status->value);
        }

        $this->get(route('admin.invoices.show', $invoice))->assertOk()->assertSee($delivered->tracking_id)->assertSee('17.50');

        // Paying 17.50 out of a 10.00 account fails; with enough money it posts an expense.
        $tab->call('openPay', $invoice->id)->set('accountId', (string) $kassa->id)->call('pay')->assertHasErrors('accountId');
        app(AccountLedger::class)->post(TransactionType::Income, $kassa, 20, $kassa);
        $tab->call('openPay', $invoice->id)->set('accountId', (string) $kassa->id)->call('pay')->assertHasNoErrors();
        $this->assertSame(InvoiceStatus::Paid, $invoice->refresh()->status);
        $this->assertSame('12.50', $kassa->refresh()->balance);

        $tab->call('confirmDelete', $invoice->id)->call('delete')->assertHasErrors('invoice');
        $tab->call('reopen', $invoice->id);
        $this->assertSame('30.00', $kassa->refresh()->balance);
        $tab->call('confirmDelete', $invoice->id)->call('delete');
        $this->assertSame(0, MerchantInvoice::count());
        $this->workflow->undo($delivered, $this->admin->id);
    }

    public function test_invoice_tab_is_scoped_to_its_merchant_and_paid_invoices_need_a_permission(): void
    {
        $this->delivered();
        $other = $this->merchant(['business_name' => 'Bravo', 'mobile' => '994509990000']);
        Livewire::test(MerchantInvoiceTab::class, ['merchantId' => $this->merchant->id])->call('openGenerate')->call('generate');
        $invoice = MerchantInvoice::firstOrFail();

        Livewire::test(MerchantInvoiceTab::class, ['merchantId' => $other->id])->assertDontSee($invoice->invoice_no)
            ->call('openPay', $invoice->id)->assertNotFound();
        Livewire::test(MerchantInvoiceTab::class, ['merchantId' => $other->id])->call('confirmDelete', $invoice->id)->assertNotFound();

        app(MerchantInvoices::class)->markPaid($invoice, $this->account(100), '2026-11-20');
        $this->actingAs(User::factory()->withPermissions(['merchant_view', 'invoice_read'])->create());
        Livewire::test(MerchantInvoiceTab::class, ['merchantId' => $this->merchant->id])->assertDontSee($invoice->invoice_no)->assertDontSeeHtml('wire:click="openGenerate"');
        $this->get(route('admin.invoices.show', $invoice))->assertForbidden();
    }
}
