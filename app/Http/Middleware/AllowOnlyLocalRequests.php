<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The dashboard can restart the computer, so it must never answer anyone but this machine.
 */
class AllowOnlyLocalRequests
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->ip(), ['127.0.0.1', '::1'], true), Response::HTTP_FORBIDDEN, 'BuhleTech PC Guardian only accepts requests from this computer.');

        return $next($request);
    }
}
