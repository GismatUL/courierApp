<?php

namespace App\Modules\Clients\Http\Middleware;

use App\Modules\Clients\Services\ClientAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every signed-in website request (after auth:sanctum):
 * - a deactivated account is signed out (tokens are refused too);
 * - a session started before the password last changed is signed out (Sanctum's own AuthenticateSession
 *   only looks at the default "web" guard, so it never sees the client guard).
 */
class ValidateClientSession
{
    public function __construct(private readonly ClientAuth $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->user();

        if ($client && ! $client->status) {
            if ($request->hasSession()) {
                $this->auth->logout($request);
            }

            return response()->json(['message' => __('Hesabınız deaktiv edilib. Dəstək ilə əlaqə saxlayın.')], 403);
        }

        if ($client && $request->hasSession() && ! $this->auth->sessionMatchesPassword($request, $client)) {
            $this->auth->logout($request);

            return response()->json(['message' => __('Unauthenticated.')], 401);
        }

        return $next($request);
    }
}
