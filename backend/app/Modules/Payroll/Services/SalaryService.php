<?php

namespace App\Modules\Payroll\Services;

use App\Modules\Access\Models\User;
use App\Modules\Couriers\Enums\BonusType;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Services\AccountLedger;
use App\Modules\Parcels\Models\ParcelEvent;
use App\Modules\Payroll\Models\SalaryGenerate;
use App\Modules\Payroll\Models\SalaryPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Maaş (spec §8.5).
 * Auto generation for a month, per active user, skipping users who already have that month (no duplicates):
 *   - a courier: salary from the courier card + bonus by bonus_type, counted on the month's deliveries (spec §13.4
 *     leaves the formula open; assumed): "Paket sayı məbləğ" = deliveries × the courier's per-delivery fee,
 *     "Faizlə" = that fee as a percentage of the delivery fees of those parcels;
 *   - a staff member: the salary on the user account, no bonus.
 * A payment comes out of an account through the Finance ledger, may not exceed what is left to pay,
 * and marks the salary "Ödənilmiş" once it is fully paid. A salary with payments can't be edited or deleted.
 */
class SalaryService
{
    public function __construct(private readonly AccountLedger $ledger) {}

    /** @return int how many salaries were generated */
    public function autoGenerate(string $month, ?int $actorId): int
    {
        $start = $this->month($month);
        $existing = SalaryGenerate::where('month', $start->toDateString())->pluck('user_id')->all();
        $couriers = Courier::query()->get()->keyBy('user_id');
        $count = 0;

        DB::transaction(function () use ($start, $existing, $couriers, $actorId, &$count) {
            $users = User::query()->where('status', true)->whereNotIn('id', $existing)->orderBy('id')->get();

            foreach ($users as $user) {
                $courier = $couriers->get($user->id);
                $salary = (float) ($courier ? $courier->salary : $user->salary);
                $bonus = $courier ? $this->bonus($courier, $start) : 0.0;

                if ($salary + $bonus <= 0) {
                    continue;
                }

                SalaryGenerate::create([
                    'user_id' => $user->id, 'month' => $start->toDateString(), 'salary' => $salary, 'bonus' => $bonus,
                    'amount' => round($salary + $bonus, 2), 'note' => 'Avtomatik yaradılıb', 'created_by' => $actorId,
                ]);
                $count++;
            }
        });

        return $count;
    }

    public function bonus(Courier $courier, Carbon $monthStart): float
    {
        if (! $courier->bonus_type) {
            return 0.0;
        }

        $from = $monthStart->copy()->startOfMonth()->utc();
        $to = $monthStart->copy()->endOfMonth()->utc();
        $deliveries = ParcelEvent::query()
            ->join('parcels', 'parcels.id', '=', 'parcel_events.parcel_id')
            ->whereIn('parcel_events.action', ['delivered', 'partial_delivered'])
            ->where('parcel_events.reverted', false)
            ->where('parcel_events.delivery_man_id', $courier->id)
            ->whereBetween('parcel_events.created_at', [$from, $to])
            ->selectRaw('count(*) as deliveries, coalesce(sum(parcels.total - parcels.cash_collection), 0) as fees')
            ->toBase()->first();

        $rate = (float) $courier->delivery_charge;

        return round(match ($courier->bonus_type) {
            BonusType::PerParcel => $deliveries->deliveries * $rate,
            BonusType::Percent => (float) $deliveries->fees * $rate / 100,
        }, 2);
    }

    /** "Əl ilə" (spec §8.5 salary-generate/store), or editing an unpaid salary. */
    public function saveManual(?SalaryGenerate $generate, int $userId, string $month, string|float $amount, ?string $note, ?int $actorId): SalaryGenerate
    {
        $start = $this->month($month)->toDateString();
        $duplicate = SalaryGenerate::where('user_id', $userId)->where('month', $start)->when($generate, fn ($q) => $q->whereKeyNot($generate->id))->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['month' => 'Bu istifadəçi üçün həmin ayın maaşı artıq yaradılıb.']);
        }

        if ($generate) {
            $this->assertNoPayments($generate);
            $generate->update(['user_id' => $userId, 'month' => $start, 'salary' => $amount, 'bonus' => 0, 'amount' => $amount, 'note' => $note ?: null]);

            return $generate;
        }

        return SalaryGenerate::create([
            'user_id' => $userId, 'month' => $start, 'salary' => $amount, 'bonus' => 0, 'amount' => $amount,
            'note' => $note ?: null, 'created_by' => $actorId,
        ]);
    }

    public function deleteGenerate(SalaryGenerate $generate): void
    {
        $this->assertNoPayments($generate);
        $generate->delete();
    }

    public function pay(int $userId, string $month, string $date, Account $account, string|float $amount, ?string $note, ?int $actorId): SalaryPayment
    {
        $amount = round((float) $amount, 2);

        return DB::transaction(function () use ($userId, $month, $date, $account, $amount, $note, $actorId) {
            $generate = SalaryGenerate::query()->lockForUpdate()
                ->where('user_id', $userId)->where('month', $this->month($month)->toDateString())->first();

            if (! $generate) {
                throw ValidationException::withMessages(['month' => 'Bu istifadəçi üçün həmin ayın maaşı yaradılmayıb (Əmək haqqı yaradın).']);
            }

            $left = round((float) $generate->amount - (float) $generate->payments()->sum('amount'), 2);

            if ($amount > $left) {
                throw ValidationException::withMessages(['amount' => 'Məbləğ ödənilməli qalıqdan ('.number_format($left, 2).' ₼) çox ola bilməz.']);
            }

            if (! $account->status) {
                throw ValidationException::withMessages(['account_id' => 'Aktiv hesab seçin.']);
            }

            $payment = SalaryPayment::create([
                'salary_generate_id' => $generate->id, 'user_id' => $userId, 'month' => $generate->month, 'date' => $date,
                'account_id' => $account->id, 'amount' => $amount, 'note' => $note ?: null, 'created_by' => $actorId,
            ]);

            $this->ledger->post(TransactionType::Expense, $account, $amount, $payment, [
                'date' => $date, 'note' => 'Maaş · '.$generate->user->name.' · '.$generate->month->format('m.Y'),
                'delivery_man_id' => Courier::where('user_id', $userId)->value('id'),
            ]);
            $this->refreshStatus($generate);

            return $payment;
        });
    }

    /** Deleting a payment returns the money to the account and reopens the salary. */
    public function deletePayment(SalaryPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $this->ledger->reverse($payment);
            $payment->delete();
            $this->refreshStatus(SalaryGenerate::findOrFail($payment->salary_generate_id));
        });
    }

    private function refreshStatus(SalaryGenerate $generate): void
    {
        $paid = (float) $generate->payments()->sum('amount');
        $generate->forceFill(['status' => $paid + 0.001 >= (float) $generate->amount ? 'paid' : 'unpaid'])->save();
    }

    private function assertNoPayments(SalaryGenerate $generate): void
    {
        if ($generate->payments()->exists()) {
            throw ValidationException::withMessages(['month' => 'Bu maaş üzrə ödəniş var; əvvəlcə ödənişi silin.']);
        }
    }

    private function month(string $month): Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            throw ValidationException::withMessages(['month' => 'Ay YYYY-MM formatında olmalıdır.']);
        }

        return Carbon::createFromFormat('!Y-m', $month, 'Asia/Baku')->startOfMonth();
    }
}
