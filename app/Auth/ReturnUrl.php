<?php

namespace App\Auth;

/**
 * Where to send somebody back to after a login or logout.
 *
 * url()->previous() trusts the Referer header, which on a link from a foreign
 * page names that page - following it would turn the login into an open
 * redirect. Only addresses on our own host are therefore accepted.
 */
class ReturnUrl
{
    public static function previous(): string
    {
        $url = url()->previous();

        return self::isLocal($url) ? $url : url('/');
    }

    /**
     * Compared as a prefix up to and including the slash that ends the host,
     * so that neither "our.host.evil.example" nor "our.host@evil.example"
     * passes. Both schemes are fine: behind a proxy that terminates TLS the
     * request itself may arrive over http.
     */
    public static function isLocal(string $url): bool
    {
        $host = request()->getHttpHost();

        return str_starts_with($url.'/', "https://{$host}/")
            || str_starts_with($url.'/', "http://{$host}/");
    }
}
