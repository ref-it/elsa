<?php

namespace App\Http\Middleware;

use App\Auth\Realm;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends a login after a fixed time, however active the session is.
 *
 * The groups claim is only read at login, so without this somebody removed
 * from a group would keep their rights for as long as they keep clicking.
 * While the session at the identity provider lasts, signing in again takes a
 * redirect and no input.
 */
class RequireRecentLogin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $realm): Response
    {
        $realm = Realm::from($realm);
        $lifetime = (int) config('auth.admin_login_lifetime') * 60;
        $loginAt = session($realm->loginAtKey());

        if (! is_int($loginAt)) {
            // A session from before this check existed: starts counting now.
            session([$realm->loginAtKey() => now()->getTimestamp()]);
        } elseif ($lifetime > 0 && now()->getTimestamp() - $loginAt >= $lifetime) {
            Auth::guard($realm->guard())->logout();
            session()->forget([$realm->loginAtKey(), $realm->sidKey()]);

            throw new AuthenticationException(guards: [$realm->guard()], redirectTo: $realm->loginUrl());
        }

        return $next($request);
    }
}
