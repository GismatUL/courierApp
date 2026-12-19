<?php

namespace App\Modules\Orders\Services;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Services\Wallet;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Models\Order;
use App\Modules\Pricing\Services\PromoCodes;
use App\Modules\Pricing\Services\QuoteService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Places a website order: prices it with the Pricing module (never with numbers from the browser), stores
 * the quote as the order's fixed price, records the promo code use, logs the first status.
 * The same Idempotency-Key from the same client returns the order it already created.
 */
class OrderPlacement
{
    /**
     * cash: paid to the courier; balance: debited from the account's wallet when the order is placed (refused when
     * too low); card: the order waits for the card payment (Clients\Services\Payments) before a courier is assigned.
     */
    public const PAYMENT_STATUS = ['cash' => 'on_delivery', 'balance' => 'paid', 'card' => 'pending'];

    private const TRACKING_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly QuoteService $quotes,
        private readonly PromoCodes $promos,
        private readonly Wallet $wallet,
    ) {}

    /**
     * $client is the person placing it; the order belongs to their account (the business for a team member).
     * $staff: an operator entered it in the admin for the client (a phone order); the first event names them.
     *
     * @return array{0: Order, 1: bool} the order, and whether it was created now
     */
    public function place(ClientAccount $client, array $input, ?string $idempotencyKey = null, ?User $staff = null): array
    {
        $placedBy = $client;
        $client = $client->account();

        if ($idempotencyKey !== null && ($existing = $this->existing($client, $idempotencyKey))) {
            return [$existing, false];
        }

        if (! array_key_exists($input['payment_method'], self::PAYMENT_STATUS)) {
            throw ValidationException::withMessages(['payment_method' => __('Bu ödəniş üsulu mümkün deyil.')]);
        }

        try {
            $order = DB::transaction(fn () => $this->create($client, $placedBy, $input, $idempotencyKey, $staff));
        } catch (UniqueConstraintViolationException $e) {
            // The same request arrived twice at once: the other one created it.
            if ($idempotencyKey !== null && ($existing = $this->existing($client, $idempotencyKey))) {
                return [$existing, false];
            }

            throw $e;
        }

        OrderStatusChanged::dispatch($order, null, OrderStatus::Searching);

        return [$order, true];
    }

    private function create(ClientAccount $client, ClientAccount $placedBy, array $input, ?string $idempotencyKey, ?User $staff = null): Order
    {
        $quote = $this->quotes->quote($input, $client);

        // A code the client chose but that no longer applies: refuse rather than charge more than they saw.
        if (! empty($input['promo']) && $quote['promo_code'] === null) {
            throw ValidationException::withMessages(['promo' => $quote['promo']['message'] ?? __('Promokod etibarsızdır və ya müddəti bitib.')]);
        }

        $order = Order::create([
            'tracking_id' => $this->trackingId(),
            'client_account_id' => $client->id,
            'placed_by_id' => $placedBy->id,
            'vehicle' => $input['vehicle'],
            'mode' => $input['mode'],
            'status' => OrderStatus::Searching,
            'weight' => $input['weight'],
            'contents' => $input['contents'] ?? null,
            'fragile' => (bool) ($input['fragile'] ?? false),
            'oversize' => (bool) ($input['oversize'] ?? false),
            'declared_value' => $input['declared_value'] ?? 0,
            'extras' => $input['extras'] ?? [],
            'distance_km' => $quote['distance_km'],
            'price_lines' => $quote['lines'],
            'discount' => $quote['discount'],
            'total' => $quote['total'],
            'promo_code_id' => $quote['promo_code']?->id,
            'payment_method' => $input['payment_method'],
            'payment_status' => self::PAYMENT_STATUS[$input['payment_method']],
            'idempotency_key' => $idempotencyKey,
        ]);

        // In the same transaction: too low a balance rolls the whole order back.
        if ($input['payment_method'] === 'balance' && bccomp((string) $order->total, '0', 2) > 0) {
            $this->wallet->debit($client, (string) $order->total, 'order', $order, __('Sifariş #:id', ['id' => $order->tracking_id]));
        }

        foreach (array_values($input['stops']) as $i => $stop) {
            $point = $quote['points'][$i];

            $order->stops()->create([
                'position' => $i,
                'kind' => $i === 0 ? 'pickup' : 'dropoff',
                'address' => $stop['address'],
                'time_window' => $stop['time_window'] ?? null,
                'contact_name' => $stop['contact_name'] ?? null,
                'contact_phone' => $stop['contact_phone'] ?? null,
                'entrance' => $stop['entrance'] ?? null,
                'note' => $stop['note'] ?? null,
                'cash_amount' => $stop['cash_amount'] ?? 0,
                // Leave at the door: only meaningful for drop-offs.
                'contactless' => $i > 0 && (bool) ($stop['contactless'] ?? false),
                // the coordinates the price was calculated from (floats formatted by sprintf, so safe in SQL)
                'location' => $point->located()
                    ? DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%.6F, %.6F), 4326)::geography', $point->lng, $point->lat))
                    : null,
            ]);
        }

        $order->events()->create(['from_status' => null, 'status' => OrderStatus::Searching] + ($staff
            ? ['actor_type' => 'staff', 'actor_id' => $staff->id]
            : ['actor_type' => 'client', 'actor_id' => $placedBy->id]));

        if ($quote['promo_code'] !== null) {
            $this->promos->redeem($quote['promo_code'], $client, $order->id, $quote['discount']);
        }

        return $order;
    }

    private function existing(ClientAccount $client, string $key): ?Order
    {
        return Order::query()->where('client_account_id', $client->id)->where('idempotency_key', $key)->first();
    }

    /** "KN" + 8 characters without look-alikes (0/O, 1/I): short to read out, hard to guess. */
    private function trackingId(): string
    {
        do {
            $id = 'KN'.collect(range(1, 8))->map(fn () => self::TRACKING_ALPHABET[random_int(0, strlen(self::TRACKING_ALPHABET) - 1)])->implode('');
        } while (Order::query()->where('tracking_id', $id)->exists());

        return $id;
    }
}
