<?php

namespace App\Providers;

use App\Auth\Realm;
use App\Http\Middleware\RequireRecentLogin;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerGates();

        // Livewire repeats only the middleware it knows on its own requests.
        Livewire::addPersistentMiddleware([RequireRecentLogin::class]);

        // Which login an unauthenticated visitor is sent to depends on where
        // they were headed: everything administrative is named "admin-...".
        Authenticate::redirectUsing(fn (Request $request): string => $request->routeIs('admin-*')
            ? Realm::Admin->loginUrl()
            : Realm::Student->loginUrl());
    }

    /**
     * The gates read the OIDC groups claim.
     *
     * Both answer for the admin realm alone: a student account is a different
     * model entirely and is turned down before a single claim is read, no
     * matter which groups its provider sends along.
     */
    private function registerGates(): void
    {
        Gate::define('admin', fn (Authenticatable $account): bool => $account instanceof User
            && $this->inGroup($account, config('app.group_admin')));

        Gate::define('election-commission', fn (Authenticatable $account): bool => $account instanceof User
            && ($this->inGroup($account, config('app.group_admin'))
                || $this->inGroup($account, config('app.group_election_commission'))));
    }

    /**
     * An unconfigured group name matches nobody, and a groups claim that is
     * missing or malformed is read as "no groups" rather than blowing up.
     */
    private function inGroup(User $user, ?string $group): bool
    {
        if ($group === null || $group === '') {
            return false;
        }

        $groups = json_decode($user->groups ?? '[]', true);

        return is_array($groups) && in_array($group, $groups, true);
    }
}
