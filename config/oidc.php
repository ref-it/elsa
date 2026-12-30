<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver prefix
    |--------------------------------------------------------------------------
    |
    | Each connection below is registered as a Socialite driver named
    | "{prefix}{connection}" - see App\Auth\Realm::driver().
    |
    */

    'driver_prefix' => 'oidc_',

    /*
    |--------------------------------------------------------------------------
    | Connections
    |--------------------------------------------------------------------------
    |
    | One connection per App\Auth\Realm: administrators and students sign in
    | at providers of their own, and the name of the connection is the name of
    | the realm. Both fall back to the single OIDC_* set that configured the
    | one provider before the realms were split, so an installation keeps
    | working until the second client has been registered.
    |
    | Each client needs its own redirect URI registered at the provider:
    | /auth/admin/callback and /auth/student/callback.
    |
    | Set 'provider' => 'keycloak' (or entra, auth0, okta, google) on a
    | connection to use the shorthand configuration of that IdP; see the
    | package README for the keys each one accepts.
    |
    */

    'connections' => [

        'admin' => [
            'base_url' => env('OIDC_ADMIN_BASE_URL', env('OIDC_BASE_URL')),
            'client_id' => env('OIDC_ADMIN_CLIENT_ID', env('OIDC_CLIENT_ID')),
            'client_secret' => env('OIDC_ADMIN_CLIENT_SECRET', env('OIDC_CLIENT_SECRET')),
            'redirect' => env('OIDC_ADMIN_REDIRECT_URI', '/auth/admin/callback'),
        ],

        'student' => [
            'base_url' => env('OIDC_STUDENT_BASE_URL', env('OIDC_BASE_URL')),
            'client_id' => env('OIDC_STUDENT_CLIENT_ID', env('OIDC_CLIENT_ID')),
            'client_secret' => env('OIDC_STUDENT_CLIENT_SECRET', env('OIDC_CLIENT_SECRET')),
            'redirect' => env('OIDC_STUDENT_REDIRECT_URI', '/auth/student/callback'),
        ],

    ],

];
