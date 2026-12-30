<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LanguageMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only languages the application ships; anything else falls back.
        $language = session('language');
        if (! is_string($language) || ! array_key_exists($language, (array) config('app.locales'))) {
            $language = 'de';
        }
        app()->setLocale($language);

        return $next($request);
    }
}
