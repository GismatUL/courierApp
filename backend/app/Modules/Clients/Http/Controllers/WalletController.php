<?php

namespace App\Modules\Clients\Http\Controllers;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\Payment;
use App\Modules\Clients\Models\WalletTransaction;
use App\Modules\Clients\Services\Payments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** /api/v1/wallet and /api/v1/payments: the account's balance, its journal, card top-ups and their status. */
class WalletController
{
    public function show(Request $request): JsonResponse
    {
        $account = $request->user()->account();
        $page = WalletTransaction::query()->where('client_account_id', $account->id)->latest('id')->paginate(10);

        return response()->json([
            'data' => [
                // Read now: another request (a payment callback, an order) may have changed it after sign-in.
                'balance' => number_format((float) ClientAccount::query()->whereKey($account->id)->value('balance'), 2, '.', ''),
                'currency' => 'AZN',
                'transactions' => $page->getCollection()->map(fn (WalletTransaction $t) => [
                    'id' => $t->id,
                    'type' => $t->type,
                    'label' => WalletTransaction::TYPES[$t->type],
                    'amount' => $t->amount,
                    'balance_after' => $t->balance_after,
                    'note' => $t->note,
                    'created_at' => $t->created_at->timezone('Asia/Baku')->toIso8601String(),
                ])->all(),
            ],
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function topUp(Request $request, Payments $payments): JsonResponse
    {
        $amount = $request->validate(['amount' => ['required', 'numeric', 'decimal:0,2']])['amount'];
        [$payment, $url] = $payments->topUp($request->user(), number_format((float) $amount, 2, '.', ''));

        return response()->json(['data' => [...$this->present($payment), 'checkout_url' => $url]], 201);
    }

    public function payment(Request $request, string $uuid): JsonResponse
    {
        return response()->json(['data' => $this->present($this->find($request, $uuid))]);
    }

    /** The test provider's checkout: the payer chooses the outcome. Unavailable with a real provider. */
    public function testResult(Request $request, string $uuid, Payments $payments): JsonResponse
    {
        abort_unless($payments->provider()->isTest(), 404);
        $success = $request->validate(['success' => ['required', 'boolean']])['success'];
        $payment = $this->find($request, $uuid);

        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages(['success' => __('Bu ödəniş artıq tamamlanıb.')]);
        }

        return response()->json(['data' => $this->present($payments->complete($payment, (bool) $success, 'test-'.$payment->id, $success ? null : __('Test ödənişi rədd edildi.')))]);
    }

    private function find(Request $request, string $uuid): Payment
    {
        return Payment::query()->where('client_account_id', $request->user()->accountId())->where('uuid', $uuid)->with('order:id,tracking_id')->firstOrFail();
    }

    private function present(Payment $p): array
    {
        return [
            'id' => $p->uuid,
            'purpose' => $p->purpose,
            'order' => $p->order?->tracking_id,
            'amount' => $p->amount,
            'status' => $p->status,
            'failure_reason' => $p->failure_reason,
            'paid_at' => $p->paid_at?->timezone('Asia/Baku')->toIso8601String(),
        ];
    }
}
