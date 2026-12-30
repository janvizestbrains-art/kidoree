<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptionalShortToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (blank($request->bearerToken()) && blank($request->header('VAuthorization'))) {
            return $next($request);
        }

        return app(ValidateShortToken::class)->handle($request, $next);
    }
}
