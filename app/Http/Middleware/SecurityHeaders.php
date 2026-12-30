<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Our own pages still see each other, which the login relies on to
        // return people to where they came from; other sites learn nothing.
        $response->headers->set('Referrer-Policy', 'same-origin');

        $maxAge = (int) config('app.hsts_max_age');

        // Browsers ignore the header over plain http.
        if ($maxAge > 0 && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}");
        }

        return $response;
    }
}
