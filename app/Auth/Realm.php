<?php

namespace App\Auth;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use LogicException;
use SocialiteProviders\OpenIDConnect\Provider;

/**
 * The two separately authenticated groups of people.
 *
 * Each realm has its own identity provider, its own guard and its own table,
 * so a login on one side can never become a session on the other - whatever
 * claims the provider sends along. The gates in AppServiceProvider type-hint
 * App\Models\User and therefore only ever answer for the admin realm.
 */
enum Realm: string
{
    /** The election commission and the administrators behind it. */
    case Admin = 'admin';

    /** Candidates today, and whoever may vote once that exists. */
    case Student = 'student';

    /**
     * The guard, which doubles as the key the login is kept under in the
     * session - that is what keeps the two sessions apart.
     *
     * The admin guard is called "web" because Laravel merges a guard of that
     * name into every application's auth config (see LoadConfiguration);
     * naming it anything else would leave a second, unused guard on the same
     * table lying around for someone to reach for by mistake.
     */
    public function guard(): string
    {
        return match ($this) {
            self::Admin => 'web',
            self::Student => 'student',
        };
    }

    /**
     * The connection in config/oidc.php that holds this realm's provider.
     */
    public function connection(): string
    {
        return $this->value;
    }

    /**
     * The Socialite driver, which the OIDC package registers for every
     * connection as "{driver_prefix}{connection}".
     */
    public function driver(): string
    {
        return config('oidc.driver_prefix', 'oidc_').$this->connection();
    }

    /**
     * This realm's OIDC provider, typed as the concrete class so that its
     * logout and back-channel methods are known.
     */
    public function provider(): Provider
    {
        $provider = Socialite::driver($this->driver());

        if (! $provider instanceof Provider) {
            throw new LogicException('The '.$this->driver().' driver is not an OpenID Connect provider.');
        }

        return $provider;
    }

    /**
     * @return class-string<User|Student>
     */
    public function model(): string
    {
        return match ($this) {
            self::Admin => User::class,
            self::Student => Student::class,
        };
    }

    public function check(): bool
    {
        return Auth::guard($this->guard())->check();
    }

    public function user(): User|Student|null
    {
        $user = Auth::guard($this->guard())->user();

        return $user instanceof User || $user instanceof Student ? $user : null;
    }

    /**
     * The signed-in student, if this is the student realm.
     */
    public function student(): ?Student
    {
        $user = $this->user();

        return $user instanceof Student ? $user : null;
    }

    /**
     * The session key for when this realm's login happened.
     */
    public function loginAtKey(): string
    {
        return 'login_at_'.$this->value;
    }

    /**
     * The session key for the provider's own session id (the "sid" claim),
     * which a back-channel logout may name instead of the account.
     */
    public function sidKey(): string
    {
        return 'oidc_sid_'.$this->value;
    }

    public function loginUrl(): string
    {
        return route('login', ['realm' => $this]);
    }

    public function logoutUrl(): string
    {
        return route('logout', ['realm' => $this]);
    }

    /**
     * The realm that is signed in, if any. Both can be at the same time - the
     * sessions are independent - in which case the admin takes precedence,
     * because that is the session the pages act on.
     */
    public static function current(): ?self
    {
        foreach (self::cases() as $realm) {
            if ($realm->check()) {
                return $realm;
            }
        }

        return null;
    }

    public static function currentUser(): User|Student|null
    {
        return self::current()?->user();
    }
}
