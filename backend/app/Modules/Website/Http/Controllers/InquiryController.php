<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Clients\Services\OneTimeCodes;
use App\Modules\Website\Http\Requests\CourierPhoneRequest;
use App\Modules\Website\Http\Requests\StoreBusinessLeadRequest;
use App\Modules\Website\Http\Requests\StoreCourierApplicationRequest;
use App\Modules\Website\Models\BusinessLead;
use App\Modules\Website\Models\CourierApplication;
use App\Modules\Website\Services\CourierApplicationPhone;
use Illuminate\Http\JsonResponse;

/**
 * Website forms: POST /api/v1/business-leads, /api/v1/courier-applications (+ /resend, /verify for the
 * applicant's SMS code). Nothing is read back.
 */
class InquiryController
{
    public function storeBusinessLead(StoreBusinessLeadRequest $request): JsonResponse
    {
        BusinessLead::create($request->safe()->except('consent'));

        return response()->json(['data' => ['received' => true]], 201);
    }

    public function storeCourierApplication(StoreCourierApplicationRequest $request, CourierApplicationPhone $phone): JsonResponse
    {
        $phone->sendAfterApplying(CourierApplication::create($request->safe()->except(['adult', 'consent'])));

        return response()->json(['data' => ['received' => true, 'resend_after' => OneTimeCodes::RESEND_SECONDS]], 201);
    }

    public function resendCourierCode(CourierPhoneRequest $request, CourierApplicationPhone $phone): JsonResponse
    {
        $phone->resend($request->validated('phone'));

        return response()->json(['data' => ['sent' => true, 'resend_after' => OneTimeCodes::RESEND_SECONDS]], 202);
    }

    public function verifyCourierPhone(CourierPhoneRequest $request, CourierApplicationPhone $phone): JsonResponse
    {
        $phone->verify($request->validated('phone'), $request->validated('code'));

        return response()->json(['data' => ['verified' => true]]);
    }
}
