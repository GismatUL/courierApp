<?php

namespace App\Modules\Orders\Services;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderRating;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The client rates a delivered order once (1–5 stars, optional comment); the rating counts for its courier. */
class OrderRatings
{
    public function rate(Order $order, ClientAccount $client, int $stars, ?string $comment): OrderRating
    {
        if ($order->client_account_id !== $client->accountId()) {
            abort(404);
        }

        if ($order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages(['stars' => __('Yalnız çatdırılmış sifarişi qiymətləndirmək olar.')]);
        }

        $already = fn () => ValidationException::withMessages(['stars' => __('Bu sifariş artıq qiymətləndirilib.')]);

        if ($order->rating()->exists()) {
            throw $already();
        }

        try {
            // Own savepoint: a concurrent duplicate must not abort a surrounding PostgreSQL transaction.
            return DB::transaction(fn () => $order->rating()->create([
                'client_account_id' => $order->client_account_id,
                'delivery_man_id' => $order->delivery_man_id,
                'stars' => $stars,
                'comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw $already();
        }
    }
}
