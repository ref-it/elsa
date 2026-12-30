<?php

use App\Auth\Realm;
use App\Auth\SessionRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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
        session()->put('intended_url', url()->previous());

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
        $oidcUser = $realm->provider()->stateless()->user();

        $model = $realm->model();

        // Matching on the subject identifier, which is what the provider
        // guarantees to be stable. The fallback picks up the rows that
        // predate the oidc_sub column; it deliberately does not match an
        // account that already carries a subject, so that nothing a provider
        // sends can take over somebody else's account.
        $account = $model::where('oidc_sub', $oidcUser->id)->first()
            ?? $model::whereNull('oidc_sub')->where('email', $oidcUser->email)->first()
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
            'oidc_token' => $oidcUser->token,
            'oidc_refresh_token' => $oidcUser->refreshToken,
            'oidc_id_token' => $oidcUser->accessTokenResponseBody['id_token'],
        ])->save();

        // Log the account into its own guard, which leaves any session in the
        // other realm untouched.
        Auth::guard($realm->guard())->login($account);

        // Redirect to the requested URL
        return redirect()->intended($intendedUrl);
    })->name('callback');

    Route::get('/logout', function (Realm $realm) {
        $idToken = $realm->user()?->oidc_id_token;

        // Log the account out of its own guard
        Auth::guard($realm->guard())->logout();

        if ($idToken === null) {
            return redirect('/');
        }

        // Tell the OIDC provider to log out the user and redirect to the last
        // page visited in the application
        return $realm->provider()->logout($idToken, url()->previous());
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

        $model = $realm->model();

        SessionRegistry::forget(
            $realm,
            $model::where('oidc_sub', $claims['sub'] ?? null)->pluck('id')
        );

        return response('', 200)->header('Cache-Control', 'no-cache, no-store');
    })->name('backchannel-logout');
});
