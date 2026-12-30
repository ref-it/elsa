<?php

use App\Auth\Realm;
use App\Auth\ReturnUrl;
use App\Auth\SessionRegistry;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Two\InvalidStateException;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| The same four routes once per App\Auth\Realm: administrators and students
| sign in at providers of their own, into guards of their own, against tables
| of their own. The {realm} segment is resolved to the enum by Laravel, so an
| unknown realm is a 404 before any of this runs.
|
*/

Route::prefix('auth/{realm}')->group(function (): void {
    Route::get('/login', function (Realm $realm) {
        // Store the requested URL in the session
        session()->put('intended_url', ReturnUrl::previous());

        // Redirect to this realm's OIDC provider for authentication
        return $realm->provider()
            ->scopes(['profile', 'email', 'groups'])
            ->redirect();
    })->name('login');

    Route::get('/callback', function (Realm $realm) {
        // Retrieve the requested URL from the session
        $intendedUrl = session('intended_url');

        // Get user information from the OIDC provider and update or create
        // the account in this realm's own table.
        //
        // Deliberately not stateless(): the state ties the callback to the
        // browser that started the login. Without it, a link carrying
        // somebody else's code would sign the visitor into that account.
        try {
            $oidcUser = $realm->provider()->user();
        } catch (InvalidStateException) {
            abort(419);
        }

        $model = $realm->model();

        // Matching on the subject identifier, which is what the provider
        // guarantees to be stable. The fallback picks up the rows that
        // predate the oidc_sub column; it deliberately does not match an
        // account that already carries a subject, so that nothing a provider
        // sends can take over somebody else's account.
        $account = $model::where('oidc_sub', $oidcUser->id)->first()
            ?? $model::whereNull('oidc_sub')->whereRaw('LOWER(email) = LOWER(?)', [$oidcUser->email])->first()
            ?? new $model;

        $account->fill([
            'oidc_sub' => $oidcUser->id,
            'username' => $oidcUser->user['preferred_username'],
            'name' => $oidcUser->name,
            'firstname' => $oidcUser->user['given_name'],
            'lastname' => $oidcUser->user['family_name'],
            'email' => $oidcUser->email,
            'groups' => json_encode($oidcUser->user['groups'] ?? []),
            'avatar' => $oidcUser->user['picture'] ?? null,
            'oidc_id_token' => $oidcUser->accessTokenResponseBody['id_token'],
        ])->save();

        // Log the account into its own guard, which leaves any session in the
        // other realm untouched.
        Auth::guard($realm->guard())->login($account);

        session([
            $realm->loginAtKey() => now()->getTimestamp(),
            $realm->sidKey() => $oidcUser->user['sid'] ?? null,
        ]);

        // Redirect to the requested URL
        return redirect()->intended($intendedUrl);
    })->name('callback');

    Route::get('/logout', function (Realm $realm) {
        try {
            $idToken = $realm->user()?->oidc_id_token;
        } catch (DecryptException) {
            // Encrypted under a key we no longer have; log out here at least.
            $idToken = null;
        }

        // Log the account out of its own guard
        Auth::guard($realm->guard())->logout();
        session()->forget([$realm->loginAtKey(), $realm->sidKey()]);

        if ($idToken === null) {
            return redirect('/');
        }

        // Tell the OIDC provider to log out the user and redirect to the last
        // page visited in the application
        return $realm->provider()->logout($idToken, ReturnUrl::previous());
    })->name('logout');

    Route::post('/backchannel-logout', function (Request $request, Realm $realm) {
        $logoutToken = $request->input('logout_token');

        if (! $logoutToken) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        try {
            $claims = $realm->provider()->verifyLogoutToken($logoutToken);
        } catch (Throwable $e) {
            return response()->json(['error' => 'invalid_token'], 400);
        }

        // The token names the account, the provider's session, or both. Without
        // an account only that one session ends - looking for an empty sub
        // would match every account that has none yet.
        if (! empty($claims['sub'])) {
            $model = $realm->model();

            SessionRegistry::forget($realm, $model::where('oidc_sub', $claims['sub'])->pluck('id'));
        } else {
            SessionRegistry::forgetSid($realm, (string) $claims['sid']);
        }

        return response('', 200)->header('Cache-Control', 'no-cache, no-store');
    })->name('backchannel-logout');
});
