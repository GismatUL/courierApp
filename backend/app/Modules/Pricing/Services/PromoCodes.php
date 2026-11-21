<?php

namespace App\Modules\Pricing\Services;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Pricing\Enums\PromoType;
use App\Modules\Pricing\Models\PromoCode;
use Illuminate\Validation\ValidationException;

/** Whether a promo code applies to an order, and how much it takes off. */
class PromoCodes
{
    /** @return array{0: ?PromoCode, 1: ?string} the code, or the reason it does not apply */
    public function check(string $code, float $subtotal, ?ClientAccount $client): array
    {
        $promo = PromoCode::query()->where('code', mb_strtoupper(trim($code)))->first();
        $now = now();

        // One message for unknown, inactive, not yet started and expired codes.
        if ($promo === null || ! $promo->status || ($promo->starts_at && $promo->starts_at->isAfter($now)) || ($promo->ends_at && $promo->ends_at->isBefore($now))) {
            return [null, __('Promokod etibarsızdır və ya müddəti bitib.')];
        }

        if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
            return [null, __('Promokodun istifadə limiti dolub.')];
        }

        if ($promo->max_uses_per_client !== null && $client !== null
            && $promo->redemptions()->where('client_account_id', $client->id)->count() >= $promo->max_uses_per_client) {
            return [null, __('Bu promokoddan artıq istifadə etmisiniz.')];
        }

        if ($subtotal < (float) $promo->min_subtotal) {
            return [null, __('Promokod :amount ₼-dən baha sifarişlərə şamil olunur.', ['amount' => number_format((float) $promo->min_subtotal, 2, ',', ' ')])];
        }

        return [$promo, null];
    }

    /**
     * Records one use when an order is placed (call inside the order's transaction). The code row is locked
     * and the limits are checked again, so two orders at once cannot both take the last use.
     */
    public function redeem(PromoCode $promo, ClientAccount $client, int $orderId, float $discount): void
    {
        $locked = PromoCode::query()->lockForUpdate()->findOrFail($promo->id);
        [$valid, $error] = $this->check($locked->code, PHP_FLOAT_MAX, $client);

        if ($valid === null) {
            throw ValidationException::withMessages(['promo' => $error]);
        }

        $locked->increment('used_count');
        $locked->redemptions()->create(['client_account_id' => $client->id, 'order_id' => $orderId, 'discount' => $discount]);
    }

    public function discount(PromoCode $promo, float $subtotal): float
    {
        $discount = $promo->type === PromoType::Percent
            ? $subtotal * (float) $promo->value / 100
            : (float) $promo->value;

        return round(min($discount, $subtotal), 2);
    }
}
