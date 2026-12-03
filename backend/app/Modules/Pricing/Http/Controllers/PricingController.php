<?php

namespace App\Modules\Pricing\Http\Controllers;

use App\Modules\Pricing\Http\Requests\QuoteRequest;
use App\Modules\Pricing\Http\Resources\PriceExtraResource;
use App\Modules\Pricing\Http\Resources\TariffResource;
use App\Modules\Pricing\Models\PriceExtra;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Pricing\Services\PricingRules;
use App\Modules\Pricing\Services\QuoteService;
use Illuminate\Http\JsonResponse;

/** GET /api/v1/tariffs (the /pricing page), POST /api/v1/quote (calculator, order form). */
class PricingController
{
    public function tariffs(PricingRules $rules): JsonResponse
    {
        return response()->json([
            'data' => [
                'vehicles' => TariffResource::collection(VehicleTariff::active()->get()),
                'extras' => PriceExtraResource::collection(PriceExtra::query()->where('status', true)->orderBy('id')->get()),
                'rules' => [
                    'scheduled_discount_pct' => $rules->scheduledDiscountPercent(),
                    'insurance_included_value' => number_format($rules->insuranceIncludedValue(), 2, '.', ''),
                    'insurance_rate_pct' => $rules->insuranceRatePercent(),
                ],
                'currency' => 'AZN',
            ],
        ]);
    }

    /** A signed-in client gets per-client promo limits checked; guests can quote too. */
    public function quote(QuoteRequest $request, QuoteService $quotes): JsonResponse
    {
        $quote = $quotes->quote($request->validated(), $request->user('sanctum')?->account());

        return response()->json(['data' => array_diff_key($quote, array_flip(['promo_code', 'discount', 'points']))]);
    }
}
