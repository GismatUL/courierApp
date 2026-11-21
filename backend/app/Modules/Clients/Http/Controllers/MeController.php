<?php

namespace App\Modules\Clients\Http\Controllers;

use App\Modules\Clients\Http\Requests\UpdateNotificationsRequest;
use App\Modules\Clients\Http\Requests\UpdatePasswordRequest;
use App\Modules\Clients\Http\Requests\UpdateProfileRequest;
use App\Modules\Clients\Http\Resources\ClientResource;
use App\Modules\Clients\Services\ClientAuth;
use Illuminate\Http\Request;

/** /api/v1/me: the signed-in website account. */
class MeController
{
    public function show(Request $request): ClientResource
    {
        return new ClientResource($request->user());
    }

    public function update(UpdateProfileRequest $request): ClientResource
    {
        $request->user()->update($request->validated());

        return new ClientResource($request->user());
    }

    public function password(UpdatePasswordRequest $request, ClientAuth $auth): ClientResource
    {
        $auth->changePassword($request, $request->user(), $request->validated('password'));

        return new ClientResource($request->user());
    }

    public function notifications(UpdateNotificationsRequest $request): ClientResource
    {
        $request->user()->update(['notifications' => $request->validated()]);

        return new ClientResource($request->user());
    }
}
