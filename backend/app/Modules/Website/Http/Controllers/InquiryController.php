<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Website\Http\Requests\StoreBusinessLeadRequest;
use App\Modules\Website\Http\Requests\StoreCourierApplicationRequest;
use App\Modules\Website\Models\BusinessLead;
use App\Modules\Website\Models\CourierApplication;
use Illuminate\Http\JsonResponse;

/** Website forms: POST /api/v1/business-leads, /api/v1/courier-applications. Nothing is read back. */
class InquiryController
{
    public function storeBusinessLead(StoreBusinessLeadRequest $request): JsonResponse
    {
        BusinessLead::create($request->safe()->except('consent'));

        return response()->json(['data' => ['received' => true]], 201);
    }

    public function storeCourierApplication(StoreCourierApplicationRequest $request): JsonResponse
    {
        CourierApplication::create($request->safe()->except(['adult', 'consent']));

        return response()->json(['data' => ['received' => true]], 201);
    }
}
