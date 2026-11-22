<?php

namespace App\Modules\Orders\Services;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The only place an order's status changes. Each change locks the order row, checks the allowed arrow
 * (OrderStatus::next()), sets the matching timestamp, logs an OrderEvent and fires OrderStatusChanged.
 */
class OrderWorkflow
{
    /** Private disk of delivery photos (served only through permission-checked controllers). */
    public const PROOF_DISK = 'local';

    public function assign(Order $order, Courier $courier, User $staff): Order
    {
        if (! $courier->user?->status) {
            throw ValidationException::withMessages(['courier' => __('Kuryer passivdir.')]);
        }

        if ($order->fresh()->payment_status === 'pending') {
            throw ValidationException::withMessages(['status' => __('Kartla ödəniş hələ alınmayıb; kuryer ödənişdən sonra təyin edilir.')]);
        }

        return $this->move($order, OrderStatus::Assigned, 'staff', $staff->id, function (Order $o) use ($courier) {
            $o->delivery_man_id = $courier->id;
            $o->assigned_at = now();
        }, courierId: $courier->id);
    }

    /** Back to the queue, e.g. the courier cannot take it. */
    public function unassign(Order $order, User $staff, ?string $note = null): Order
    {
        return $this->move($order, OrderStatus::Searching, 'staff', $staff->id, function (Order $o) {
            $o->delivery_man_id = null;
            $o->assigned_at = null;
        }, $note);
    }

    public function pickUp(Order $order, User $staff): Order
    {
        return $this->move($order, OrderStatus::PickedUp, 'staff', $staff->id, fn (Order $o) => $o->picked_up_at = now());
    }

    /** Delivered, with the proof: who received it and, optionally, a photo (stored privately under a generated name). */
    public function deliver(Order $order, User $staff, ?string $receivedBy = null, ?UploadedFile $photo = null): Order
    {
        $path = $photo?->store('order-proofs', self::PROOF_DISK);

        try {
            return $this->move($order, OrderStatus::Delivered, 'staff', $staff->id, function (Order $o) use ($receivedBy, $path) {
                $o->delivered_at = now();
                $o->received_by = $receivedBy !== null && trim($receivedBy) !== '' ? trim($receivedBy) : null;
                $o->proof_photo_path = $path ?: null;
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk(self::PROOF_DISK)->delete($path);
            }

            throw $e;
        }
    }

    public function cancelByStaff(Order $order, User $staff, string $reason): Order
    {
        return $this->move($order, OrderStatus::Cancelled, 'staff', $staff->id, fn (Order $o) => $o->fill([
            'cancelled_at' => now(), 'cancelled_by' => 'staff', 'cancel_reason' => $reason,
        ]), $reason);
    }

    /** Clients may cancel only until the courier has the parcel. */
    public function cancelByClient(Order $order, ClientAccount $client, ?string $reason): Order
    {
        return $this->move($order, OrderStatus::Cancelled, 'client', $client->id, function (Order $o) use ($reason) {
            if (! $o->status->cancellableByClient()) {
                throw ValidationException::withMessages(['status' => __('Kuryer bağlamanı götürüb; sifarişi ləğv etmək üçün dəstək ilə əlaqə saxlayın.')]);
            }

            $o->fill(['cancelled_at' => now(), 'cancelled_by' => 'client', 'cancel_reason' => $reason]);
        }, $reason);
    }

    /** @param callable(Order): mixed $apply */
    private function move(Order $order, OrderStatus $to, string $actorType, int $actorId, callable $apply, ?string $note = null, ?int $courierId = null): Order
    {
        [$fresh, $from] = DB::transaction(function () use ($order, $to, $actorType, $actorId, $apply, $note, $courierId) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canMoveTo($to)) {
                throw ValidationException::withMessages(['status' => __('«:from» statusundan «:to» statusuna keçmək olmaz.', ['from' => $from->label(), 'to' => $to->label()])]);
            }

            $apply($locked);
            $locked->status = $to;
            $locked->save();

            $locked->events()->create([
                'from_status' => $from, 'status' => $to, 'actor_type' => $actorType, 'actor_id' => $actorId,
                'delivery_man_id' => $courierId ?? $locked->delivery_man_id, 'note' => $note,
            ]);

            return [$locked, $from];
        });

        OrderStatusChanged::dispatch($fresh, $from, $to);

        return $fresh;
    }
}
