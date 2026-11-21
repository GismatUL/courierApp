<?php

namespace App\Modules\Clients\Http\Controllers;

use App\Modules\Clients\Enums\OtpPurpose;
use App\Modules\Clients\Http\Requests\LoginRequest;
use App\Modules\Clients\Http\Requests\SendCodeRequest;
use App\Modules\Clients\Http\Requests\VerifyCodeRequest;
use App\Modules\Clients\Http\Resources\ClientResource;
use App\Modules\Clients\Services\ClientAuth;
use App\Modules\Clients\Services\OneTimeCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** /api/v1/auth/*: website sign-in by password or SMS code, and sign-out. */
class AuthController
{
    public function __construct(private readonly ClientAuth $auth) {}

    public function login(LoginRequest $request): ClientResource
    {
        return new ClientResource($this->auth->loginWithPassword($request, $request->validated('phone'), $request->validated('password')));
    }

    /** Always the same answer, whether or not the number has an account. */
    public function sendCode(SendCodeRequest $request, OneTimeCodes $codes): JsonResponse
    {
        $codes->send($request->validated('phone'), OtpPurpose::Login);

        return response()->json(['data' => ['sent' => true, 'resend_after' => OneTimeCodes::RESEND_SECONDS]], 202);
    }

    public function verifyCode(VerifyCodeRequest $request): JsonResponse
    {
        [$account, $created] = $this->auth->loginWithCode($request, $request->validated('phone'), $request->validated('code'), $request->accountType());

        return (new ClientResource($account))->additional(['meta' => ['created' => $created]])->response()->setStatusCode($created ? 201 : 200);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request);

        return response()->noContent();
    }
}
