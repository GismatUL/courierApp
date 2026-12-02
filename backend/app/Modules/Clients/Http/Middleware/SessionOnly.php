<?php

namespace App\Modules\Clients\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Account settings (profile, password, team, API keys, wallet top-ups) only from a signed-in website session:
 * a business API key reaches the order endpoints, never the account itself (a leaked key cannot mint keys).
 */
class SessionOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->currentAccessToken() instanceof PersonalAccessToken) {
            return response()->json(['message' => __('API açarı ilə bu əməliyyat mümkün deyil.')], 403);
        }

        return $next($request);
    }
}
