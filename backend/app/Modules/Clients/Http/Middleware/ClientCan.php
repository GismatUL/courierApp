<?php

namespace App\Modules\Clients\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** `client.can:<ability>`: the signed-in member's role (TeamRole) must include the ability. */
class ClientCan
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        if (! $request->user()?->mayDo($ability)) {
            return response()->json(['message' => __('Bu əməliyyat üçün icazəniz yoxdur.')], 403);
        }

        return $next($request);
    }
}
